<?php

use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Support\UiLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    if (! Schema::hasColumn('documents', 'related_links')) {
        Schema::table('documents', function ($table) {
            $table->text('related_links')->nullable();
        });
    }

    foreach (['admin', 'mr', 'director', 'kabag', 'auditor', 'viewer'] as $role) {
        Role::firstOrCreate(['name' => $role]);
    }
});

function makeLocaleUser(string $role, ?Department $dept = null): User
{
    $user = User::factory()->create(['department_id' => $dept?->id]);
    $user->assignRole($role);

    return $user;
}

test('default mode preserves original UI and shows Mandarin toggle button', function () {
    $mr = makeLocaleUser('mr');

    $this->actingAs($mr)
        ->get(route('documents.index'))
        ->assertOk()
        ->assertSee('Daftar Dokumen')
        ->assertSee('Document Explorer')
        ->assertSee('繁體中文')
        ->assertDontSee('文件清單');
});

test('locale toggle requires auth, switches session mode without DB writes, and prevents open redirects', function () {
    $this->post(route('locale.toggle'))->assertRedirect(route('login'));

    $mr = makeLocaleUser('mr');
    $beforeUpdatedAt = $mr->fresh()->updated_at;

    // External open redirect must be rejected and fallback to dashboard
    $this->actingAs($mr)
        ->post(route('locale.toggle'), ['redirect_to' => 'https://evil.example.com/phish'])
        ->assertRedirect(route('dashboard.index'))
        ->assertSessionHas('ui_mode', UiLocale::MODE_MANDARIN);

    // Protocol-relative //evil.com must also be rejected
    $this->actingAs($mr)
        ->post(route('locale.toggle'), ['redirect_to' => '//evil.example.com/phish'])
        ->assertRedirect(route('dashboard.index'))
        ->assertSessionHas('ui_mode', UiLocale::MODE_DEFAULT);

    // Internal relative redirect works safely
    $this->actingAs($mr)
        ->post(route('locale.toggle'), ['redirect_to' => '/documents/explorer'])
        ->assertRedirect('/documents/explorer')
        ->assertSessionHas('ui_mode', UiLocale::MODE_MANDARIN);

    expect($mr->fresh()->updated_at->eq($beforeUpdatedAt))->toBeTrue();
});

test('mandarin mode translates sidebar and controlled metadata while preserving codes, revisions, and free text', function () {
    $dept = Department::create(['code' => 'GUD-BHN', 'name' => 'Gudang Bahan']);
    $cat = Category::create(['code' => 'PJM', 'slug' => 'pjm', 'name' => 'Prosedur Jaminan Mutu']);
    $mr = makeLocaleUser('mr', $dept);

    $doc = Document::create([
        'doc_code'        => 'PJM.GUD-BHN.01',
        'title'           => 'PROSEDUR KERJA GUDANG BAHAN BAKU',
        'department_id'   => $dept->id,
        'category_id'     => $cat->id,
        'revision_number' => 3,
        'revision_date'   => '2025-12-06',
        'created_by'      => $mr->id,
    ]);

    $ver = DocumentVersion::create([
        'document_id'   => $doc->id,
        'version_label' => 'v3',
        'status'        => 'approved',
        'pasted_text'   => 'Teks asli dokumen ISO 9001:2015 toleransi 0.5 mm.',
        'plain_text'    => 'Teks asli dokumen ISO 9001:2015 toleransi 0.5 mm.',
        'created_by'    => $mr->id,
    ]);
    $doc->update(['current_version_id' => $ver->id]);

    // Switch to Mandarin Mode
    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.index'))
        ->assertOk()
        ->assertSee('Default Mode')
        ->assertSee('文件清單')
        ->assertSee('文件總覽')
        ->assertSee('關聯圖譜')
        ->assertSee('文件編號')
        ->assertSee('已核准')
        ->assertSee('PJM.GUD-BHN.01')
        ->assertSee('Rev. 03')
        ->assertSee('PROSEDUR KERJA GUDANG BAHAN BAKU');

    // Document Detail preserves doc_code, revision, dates, and extracted text while translating metadata labels
    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc->id))
        ->assertOk()
        ->assertSee('原料倉庫') // GUD-BHN
        ->assertSee('作業程序') // PJM
        ->assertSee('PJM.GUD-BHN.01')
        ->assertSee('Rev. 03')
        ->assertSee('06 Dec 2025')
        ->assertSee('此版本尚未提供繁體中文翻譯。')
        ->assertDontSee('Teks asli dokumen ISO 9001:2015 toleransi 0.5 mm.');
});

test('role-based sidebar visibility and translation fallback work safely in mandarin mode', function () {
    $viewer = makeLocaleUser('viewer');

    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.index'))
        ->assertOk()
        ->assertSee('文件清單')
        ->assertDontSee('關聯審核')
        ->assertDontSee('核簽佇列')
        ->assertDontSee('稽核軌跡');

    // Fallback check in Mandarin mode
    app()->setLocale(UiLocale::MODE_MANDARIN);
    expect(UiLocale::t('nonexistent.key', 'Original Text'))->toBe('Original Text')
        ->and(UiLocale::category('UNKNOWN_CAT', 'Unknown Category'))->toBe('Unknown Category')
        ->and(UiLocale::department('UNKNOWN_DEPT', 'Unknown Dept'))->toBe('Unknown Dept');
    app()->setLocale('en');
});

test('phase 1.1 localizes detail actions, compare engine, explorer/graph/proposal filters, and admin secondary pages', function () {
    $dept = Department::create(['code' => 'QA', 'name' => 'QA']);
    $cat = Category::create(['code' => 'IK', 'slug' => 'ik', 'name' => 'Instruksi Kerja']);
    $mr = makeLocaleUser('mr', $dept);

    $doc = Document::create([
        'doc_code'        => 'IK.QA.01',
        'title'           => 'INSPEKSI FINAL',
        'department_id'   => $dept->id,
        'category_id'     => $cat->id,
        'revision_number' => 1,
        'created_by'      => $mr->id,
    ]);
    $v1 = DocumentVersion::create([
        'document_id'   => $doc->id,
        'version_label' => 'v1',
        'status'        => 'approved',
        'pasted_text'   => 'Konten v1 asli',
        'plain_text'    => 'Konten v1 asli',
        'created_by'    => $mr->id,
    ]);
    $v2 = DocumentVersion::create([
        'document_id'   => $doc->id,
        'version_label' => 'v2',
        'status'        => 'approved',
        'pasted_text'   => 'Konten v2 asli',
        'plain_text'    => 'Konten v2 asli',
        'created_by'    => $mr->id,
    ]);
    $doc->update(['current_version_id' => $v2->id]);

    // Document Detail actions & panels
    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc->id))
        ->assertOk()
        ->assertSee('編輯中繼資料')
        ->assertSee('建立修訂版')
        ->assertSee('版本比對')
        ->assertSee('現行版本資訊')
        ->assertSee('文件資訊')
        ->assertSee('審查排程');

    // Compare Engine
    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.compare', $doc->id))
        ->assertOk()
        ->assertSee('版本比對引擎')
        ->assertSee('返回文件明細')
        ->assertSee('IK.QA.01');

    // Explorer & Graph filter dropdowns
    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.explorer'))
        ->assertOk()
        ->assertSee('PDF 路徑登錄')
        ->assertSee('PDF 實體檔案狀態')
        ->assertSee('文字可用性');

    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.graph'))
        ->assertOk()
        ->assertSee('版面配置')
        ->assertSee('節點間距')
        ->assertSee('聚焦深度')
        ->assertSee('聚焦方向');

    // Admin secondary pages
    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('categories.index'))
        ->assertOk()
        ->assertSee('文件類別管理');

    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('departments.index'))
        ->assertOk()
        ->assertSee('部門管理');

    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('audit.index'))
        ->assertOk()
        ->assertSee('系統稽核軌跡');

    // 7 mandatory routes in Mandarin Mode
    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('recycle.index'))
        ->assertOk()
        ->assertSee('回收桶 — 已刪除版本')
        ->assertSee('提交者');

    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('distribution.index'))
        ->assertOk()
        ->assertSee('文件分發登記表')
        ->assertSee('追蹤編號')
        ->assertSee('匯出 CSV');

    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('departments.index'))
        ->assertOk()
        ->assertSee('部門管理')
        ->assertSee('部門名稱')
        ->assertSee('負責人');

    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('categories.index'))
        ->assertOk()
        ->assertSee('文件類別管理')
        ->assertSee('作業指導書');

    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('reviews.due'))
        ->assertOk()
        ->assertSee('定期審查');

    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('approval.index'))
        ->assertOk()
        ->assertSee('核簽階段')
        ->assertSee('比對選取項目');

    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('dashboard.index'))
        ->assertOk()
        ->assertSee('新增文件')
        ->assertSee('核簽動態')
        ->assertSee('法規遵循健康度');
});

test('locale toggle preserves subdirectory base path once for relative URI', function () {
    $mr = makeLocaleUser('mr');
    $server = [
        'HTTP_HOST'       => '127.0.0.1',
        'SCRIPT_NAME'     => '/Library-ISO/public/index.php',
        'SCRIPT_FILENAME' => base_path('public/index.php'),
        'PHP_SELF'        => '/Library-ISO/public/index.php/locale/toggle',
    ];

    $res = $this->actingAs($mr)
        ->withServerVariables($server)
        ->post('/Library-ISO/public/index.php/locale/toggle', [
            'redirect_to' => '/Library-ISO/public/index.php/distribution-register',
        ]);

    $res->assertStatus(302)->assertSessionHas('ui_mode', UiLocale::MODE_MANDARIN);
    $loc = $res->headers->get('Location');
    expect($loc)->toBe('http://localhost/Library-ISO/public/index.php/distribution-register')
        ->and(substr_count($loc, '/Library-ISO/public/index.php'))->toBe(1);
});

test('locale toggle preserves subdirectory base path once and query string for full URL', function () {
    $mr = makeLocaleUser('mr');
    $server = [
        'HTTP_HOST'       => '127.0.0.1',
        'SCRIPT_NAME'     => '/Library-ISO/public/index.php',
        'SCRIPT_FILENAME' => base_path('public/index.php'),
        'PHP_SELF'        => '/Library-ISO/public/index.php/locale/toggle',
    ];

    $res = $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->withServerVariables($server)
        ->post('/Library-ISO/public/index.php/locale/toggle', [
            'redirect_to' => 'http://localhost/Library-ISO/public/index.php/documents/explorer?category=IK&per_page=50',
        ]);

    $res->assertStatus(302)->assertSessionHas('ui_mode', UiLocale::MODE_DEFAULT);
    $loc = $res->headers->get('Location');
    expect($loc)->toBe('http://localhost/Library-ISO/public/index.php/documents/explorer?category=IK&per_page=50')
        ->and(substr_count($loc, '/Library-ISO/public/index.php'))->toBe(1);
});

test('locale toggle rejects malformed or external redirects and falls back to dashboard under subdirectory', function (string $badTarget) {
    $mr = makeLocaleUser('mr');
    $server = [
        'HTTP_HOST'       => '127.0.0.1',
        'SCRIPT_NAME'     => '/Library-ISO/public/index.php',
        'SCRIPT_FILENAME' => base_path('public/index.php'),
        'PHP_SELF'        => '/Library-ISO/public/index.php/locale/toggle',
    ];

    $res = $this->actingAs($mr)
        ->withServerVariables($server)
        ->post('/Library-ISO/public/index.php/locale/toggle', [
            'redirect_to' => $badTarget,
        ]);

    $res->assertStatus(302);
    $loc = $res->headers->get('Location');
    $expected = $badTarget === ''
        ? 'http://localhost/Library-ISO/public/index.php'
        : 'http://localhost/Library-ISO/public/index.php/dashboard';
    expect($loc)->toBe($expected)
        ->and(substr_count($loc, '/Library-ISO/public/index.php'))->toBe(1);
})->with([
    'external https'   => ['https://evil.example.com/phish'],
    'protocol rel'     => ['//evil.example.com/phish'],
    'triple slash'     => ['///evil.example.com'],
    'javascript proto' => ['javascript:alert(1)'],
    'backslash'        => ['\\evil\\path'],
    'empty string'     => [''],
]);
