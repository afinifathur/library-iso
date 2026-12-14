<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class DocumentInventoryService
{
    public const ALLOWED_PER_PAGE = [25, 50, 100];

    /**
     * Determine whether the user can view documents without an active version.
     */
    public function canViewNoVersion(?User $user): bool
    {
        return $user !== null
            && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['admin', 'mr', 'director']);
    }

    /**
     * Build the summary card counts from actual database queries.
     */
    public function getSummary(?User $user): array
    {
        $canViewNoVersion = $this->canViewNoVersion($user);

        $baseQuery = Document::query()
            ->when(!$canViewNoVersion, fn (Builder $q) => $q->whereNotNull('current_version_id'));

        $totalDocuments = (clone $baseQuery)->count();

        $approvedActive = (clone $baseQuery)
            ->whereNotNull('current_version_id')
            ->whereHas('activeVersion', fn (Builder $q) => $q->where('status', 'approved'))
            ->count();

        $noVersion = $canViewNoVersion
            ? (clone $baseQuery)->whereNull('current_version_id')->count()
            : 0;

        $withHistoricalLinks = (clone $baseQuery)
            ->where(fn (Builder $q) => $this->applyHasLinksCondition($q, true))
            ->count();

        $withoutExtractedText = (clone $baseQuery)
            ->where(function (Builder $q) {
                $q->whereNull('current_version_id')
                  ->orWhereHas('activeVersion', function (Builder $qv) {
                      $qv->whereRaw("LENGTH(TRIM(COALESCE(plain_text, ''))) = 0")
                         ->whereRaw("LENGTH(TRIM(COALESCE(pasted_text, ''))) = 0");
                  });
            })
            ->count();

        return [
            'total_documents'        => $totalDocuments,
            'approved_active'        => $approvedActive,
            'no_version'             => $noVersion,
            'with_historical_links'  => $withHistoricalLinks,
            'without_extracted_text' => $withoutExtractedText,
        ];
    }

    /**
     * Query paginated document inventory with filters, without loading longtext columns.
     */
    public function getInventory(?User $user, array $filters): LengthAwarePaginator
    {
        $canViewNoVersion = $this->canViewNoVersion($user);
        $requestedPerPage = (int) ($filters['per_page'] ?? 25);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true)
            ? $requestedPerPage
            : 25;

        $query = Document::query()
            ->with([
                'department:id,code,name',
                'categoryRecord:id,code,name',
                'activeVersion' => function ($q) {
                    $q->select([
                        'id',
                        'document_id',
                        'version_label',
                        'status',
                        'pdf_path',
                        'file_path',
                        'master_path',
                    ])
                    ->selectRaw("CASE WHEN LENGTH(TRIM(COALESCE(plain_text, ''))) > 0 THEN 1 ELSE 0 END AS has_plain_text")
                    ->selectRaw("CASE WHEN LENGTH(TRIM(COALESCE(pasted_text, ''))) > 0 THEN 1 ELSE 0 END AS has_pasted_text");
                },
            ])
            ->when(!$canViewNoVersion, fn (Builder $q) => $q->whereNotNull('current_version_id'));

        $this->applyFilters($query, $filters);

        // Optional physical PDF existence filter (evaluated before pagination)
        $pdfExistsFilter = (string) ($filters['pdf_exists'] ?? '');
        if ($pdfExistsFilter === 'unregistered') {
            $query->where(function (Builder $q) {
                $q->whereNull('current_version_id')
                  ->orWhereHas('activeVersion', fn (Builder $qv) => $qv->whereNull('pdf_path')->orWhereRaw("TRIM(pdf_path) = ''"));
            });
        } elseif (in_array($pdfExistsFilter, ['yes', 'exists', 'missing', 'no'], true)) {
            $matchingIds = $this->resolvePhysicalPdfMatchingIds(clone $query, $pdfExistsFilter);
            $query->whereIn('documents.id', $matchingIds);
        }

        $paginator = $query
            ->orderBy('doc_code')
            ->paginate($perPage)
            ->withQueryString();

        // Attach 3-state PDF readiness flag only for the current page items
        $disk = Storage::disk('documents');
        $paginator->getCollection()->transform(function (Document $doc) use ($disk) {
            $pdfPath = trim((string) ($doc->activeVersion?->pdf_path ?? ''));
            if ($pdfPath === '') {
                $pdfState = 'unregistered';
                $pdfRegistered = false;
                $pdfExists = false;
            } else {
                $pdfRegistered = true;
                $pdfExists = $disk->exists($pdfPath);
                $pdfState = $pdfExists ? 'exists' : 'missing';
            }

            $doc->setAttribute('pdf_registered', $pdfRegistered);
            $doc->setAttribute('pdf_physically_exists', $pdfExists);
            $doc->setAttribute('pdf_state', $pdfState);
            $doc->setAttribute('historical_links_count', is_array($doc->related_links) ? count($doc->related_links) : 0);
            return $doc;
        });

        return $paginator;
    }

    /**
     * Apply SQL filters to the inventory query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $includeContent = !isset($filters['include_content']) || $filters['include_content'] !== '0';

            $query->where(function (Builder $q) use ($search, $includeContent) {
                $q->where('doc_code', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%");

                if ($includeContent) {
                    $q->orWhereHas('activeVersion', function (Builder $qv) use ($search) {
                        $qv->where(function (Builder $qText) use ($search) {
                            $qText->where('plain_text', 'like', "%{$search}%")
                                  ->orWhere('pasted_text', 'like', "%{$search}%");
                        });
                    });
                }
            });
        }

        if (!empty($filters['department'])) {
            $dept = (string) $filters['department'];
            if (ctype_digit($dept)) {
                $query->where('department_id', (int) $dept);
            } else {
                $query->whereHas('department', fn (Builder $qd) => $qd->where('code', $dept));
            }
        }

        if (!empty($filters['category'])) {
            $cat = (string) $filters['category'];
            if ($cat === 'none') {
                $query->whereNull('category_id');
            } elseif (ctype_digit($cat)) {
                $query->where('category_id', (int) $cat);
            } else {
                $query->whereHas('categoryRecord', fn (Builder $qc) => $qc->where('code', $cat));
            }
        }

        if (!empty($filters['version_status'])) {
            $status = (string) $filters['version_status'];
            if ($status === 'no_version') {
                $query->whereNull('current_version_id');
            } else {
                $query->whereHas('activeVersion', fn (Builder $qv) => $qv->where('status', $status));
            }
        }

        if (!empty($filters['pdf_registered'])) {
            if ($filters['pdf_registered'] === 'yes') {
                $query->whereHas('activeVersion', fn (Builder $qv) => $qv->whereNotNull('pdf_path')->whereRaw("TRIM(pdf_path) != ''"));
            } elseif ($filters['pdf_registered'] === 'no') {
                $query->where(function (Builder $q) {
                    $q->whereNull('current_version_id')
                      ->orWhereHas('activeVersion', fn (Builder $qv) => $qv->whereNull('pdf_path')->orWhereRaw("TRIM(pdf_path) = ''"));
                });
            }
        }

        if (!empty($filters['text_availability'])) {
            if ($filters['text_availability'] === 'yes') {
                $query->whereHas('activeVersion', function (Builder $qv) {
                    $qv->whereRaw("LENGTH(TRIM(COALESCE(plain_text, ''))) > 0")
                       ->orWhereRaw("LENGTH(TRIM(COALESCE(pasted_text, ''))) > 0");
                });
            } elseif ($filters['text_availability'] === 'no') {
                $query->where(function (Builder $q) {
                    $q->whereNull('current_version_id')
                      ->orWhereHas('activeVersion', function (Builder $qv) {
                          $qv->whereRaw("LENGTH(TRIM(COALESCE(plain_text, ''))) = 0")
                             ->whereRaw("LENGTH(TRIM(COALESCE(pasted_text, ''))) = 0");
                      });
                });
            }
        }

        if (!empty($filters['has_links'])) {
            if ($filters['has_links'] === 'yes') {
                $this->applyHasLinksCondition($query, true);
            } elseif ($filters['has_links'] === 'no') {
                $this->applyHasLinksCondition($query, false);
            }
        }
    }

    /**
     * Filter documents with or without non-empty historical related_links,
     * independent of whitespace formatting inside empty JSON arrays.
     */
    protected function applyHasLinksCondition(Builder $query, bool $hasLinks): void
    {
        if ($hasLinks) {
            $query->whereNotNull('related_links')
                  ->whereRaw("TRIM(related_links) != ''")
                  ->whereRaw("REPLACE(REPLACE(REPLACE(TRIM(related_links), ' ', ''), CHAR(9), ''), CHAR(10), '') != '[]'")
                  ->whereRaw("REPLACE(TRIM(related_links), ' ', '') != 'null'");
        } else {
            $query->where(function (Builder $q) {
                $q->whereNull('related_links')
                  ->orWhereRaw("TRIM(related_links) = ''")
                  ->orWhereRaw("REPLACE(REPLACE(REPLACE(TRIM(related_links), ' ', ''), CHAR(9), ''), CHAR(10), '') = '[]'")
                  ->orWhereRaw("REPLACE(TRIM(related_links), ' ', '') = 'null'");
            });
        }
    }

    /**
     * Resolve document IDs matching physical PDF existence on the documents disk.
     */
    protected function resolvePhysicalPdfMatchingIds(Builder $candidateQuery, string $mode): array
    {
        $disk = Storage::disk('documents');

        // Clear inherited eager loads (department, categoryRecord, full activeVersion)
        $candidates = $candidateQuery
            ->setEagerLoads([])
            ->with('activeVersion:id,pdf_path')
            ->get(['id', 'current_version_id']);

        $ids = [];
        foreach ($candidates as $doc) {
            $path = trim((string) ($doc->activeVersion?->pdf_path ?? ''));
            $isRegistered = $path !== '';
            $existsOnDisk = $isRegistered && $disk->exists($path);

            $matches = match ($mode) {
                'yes', 'exists' => $existsOnDisk,
                'missing'       => $isRegistered && !$existsOnDisk,
                'no'            => !$existsOnDisk,
                default         => false,
            };

            if ($matches) {
                $ids[] = $doc->id;
            }
        }

        return $ids ?: [-1];
    }
}
