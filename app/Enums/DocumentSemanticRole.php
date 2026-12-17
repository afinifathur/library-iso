<?php

namespace App\Enums;

enum DocumentSemanticRole: string
{
    case GOVERNS_DOCUMENT = 'governs_document';
    case STRUCTURAL_PARENT_OF = 'structural_parent_of';
    case USES_FORM = 'uses_form';
    case REFERENCES_DOCUMENT = 'references_document';
    case ASSIGNS_RESPONSIBILITY = 'assigns_responsibility';
    case SUPPORTS_PROCESS = 'supports_process';
    case RELATED_DOCUMENT = 'related_document';
    case REFERENCES_STANDARD = 'references_standard';
    case USES_EXTERNAL_DOCUMENT = 'uses_external_document';

    public function isHierarchical(): bool
    {
        return match ($this) {
            self::GOVERNS_DOCUMENT, self::STRUCTURAL_PARENT_OF => true,
            default => false,
        };
    }

    public function compatibleRelationType(): string
    {
        return match ($this) {
            self::RELATED_DOCUMENT => 'related',
            default => 'references',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::GOVERNS_DOCUMENT => 'Governs Document',
            self::STRUCTURAL_PARENT_OF => 'Structural Parent Of',
            self::USES_FORM => 'Uses Form',
            self::REFERENCES_DOCUMENT => 'References Document',
            self::ASSIGNS_RESPONSIBILITY => 'Assigns Responsibility',
            self::SUPPORTS_PROCESS => 'Supports Process',
            self::RELATED_DOCUMENT => 'Related Document',
            self::REFERENCES_STANDARD => 'References Standard',
            self::USES_EXTERNAL_DOCUMENT => 'Uses External Document',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::GOVERNS_DOCUMENT => 'High-level policy or manual that governs a subordinate procedure or controlled document.',
            self::STRUCTURAL_PARENT_OF => 'Parent procedure or controlled document that structurally owns a child work instruction or subordinate document.',
            self::USES_FORM => 'Procedure or work instruction that uses a controlled form or record template.',
            self::REFERENCES_DOCUMENT => 'Document that cites or refers to another controlled internal document.',
            self::ASSIGNS_RESPONSIBILITY => 'Document that assigns or defines operational responsibilities in a job description or role charter.',
            self::SUPPORTS_PROCESS => 'Supporting document (such as a job description or guideline) that supports a core procedure or process.',
            self::RELATED_DOCUMENT => 'Horizontal peer relationship between documents without parent-child hierarchy.',
            self::REFERENCES_STANDARD => 'Document that cites an external normative standard (e.g. ISO, ASTM, JIS, SNI).',
            self::USES_EXTERNAL_DOCUMENT => 'Document that uses or relies upon an external document (DE).',
        };
    }

    public static function structuralValues(): array
    {
        return [
            self::GOVERNS_DOCUMENT->value,
            self::STRUCTURAL_PARENT_OF->value,
        ];
    }

    public static function options(): array
    {
        return array_map(
            static fn (self $role) => [
                'value' => $role->value,
                'label' => $role->label(),
                'description' => $role->description(),
                'compatible_relation_type' => $role->compatibleRelationType(),
                'is_hierarchical' => $role->isHierarchical(),
            ],
            self::cases()
        );
    }
}
