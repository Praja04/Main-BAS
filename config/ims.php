<?php

return [
    /*
     * Master Departemen dan Divisi/Bagian sekarang bersumber dari tabel database
     * `departments` & `divisions` melalui App\Services\OrganizationMasterService.
     */

    'request_types' => [
        'New Doc.',
        'Revise',
        'Obsolete',
    ],

    'max_revisions' => 2,

    'document_types' => [
        'Form Digital',
        'Form Manual',
        'Hazard Analysis',
        'Logbook',
        'Manual',
        'Risk Analysis',
        'SOP',
        'WI',
        'BPS',
        'OPL',
    ],

    'approval_matrix' => [
        'Form Digital' => ['SPV', 'DH', 'DC Center'],
        'Form Manual' => ['SPV', 'DH', 'DC Center'],
        'Hazard Analysis' => ['DH', 'MR', 'FM', 'DC Center'],
        'Logbook' => ['SPV', 'DH', 'DC Center'],
        'Manual' => ['DH', 'MR', 'FM', 'DC Center'],
        'Risk Analysis' => ['DH', 'MR', 'FM', 'DC Center'],
        'SOP' => ['DH', 'MR', 'FM', 'DC Center'],
        'WI' => ['SPV', 'DH', 'MR', 'DC Center'],
        'BPS' => ['SPV', 'DH', 'MR', 'DC Center'],
        'OPL' => ['SPV', 'DH', 'MR', 'DC Center'],
    ],

    'approval_roles' => [
        'SPV',
        'DH',
        'MR',
        'FM',
        'DC Center',
    ],

    'approval_modules' => [
        'ALL' => 'Universal (Semua Modul)',
        'document_control' => 'Document Control',
        'moc' => 'MOC',
        'audit' => 'Audit',
        'mr' => 'MR (Management Review)',
        'cpar' => 'CPAR',
        'pest_control' => 'Pest Control',
        'halal' => 'Halal',
    ],

    'jabatan_options' => [
        'operator' => 'Operator',
        'staff' => 'Staff',
        'foreman' => 'Foreman',
        'supervisor' => 'Supervisor',
        'chief_supervisor' => 'Chief Supervisor',
        'dept_head' => 'Dept Head',
        'mr' => 'Management Representative',
        'fm' => 'Factory Manager',
        'dc_center' => 'DC Center',
    ],

    'placeholder_modules' => [
        'moc' => [
            'title' => 'MOC (Management of Change)',
            'subtitle' => 'Change Control & Impact Assessment',
            'description' => 'Modul Management of Change untuk pengajuan perubahan proses, peralatan, material, atau sistem manajemen beserta evaluasi risiko dan approval-nya sedang dalam tahap pengembangan.',
        ],
        'audit' => [
            'title' => 'Audit',
            'subtitle' => 'Internal & External Audit Management',
            'description' => 'Modul penjadwalan audit, checklist temuan, serta tindak lanjut audit internal/eksternal sedang dalam tahap pengembangan.',
        ],
        'mr' => [
            'title' => 'MR (Management Review)',
            'subtitle' => 'Management Review & Action Tracking',
            'description' => 'Modul notulensi Tinjauan Manajemen, materi review KPI, dan monitoring action items sedang dalam tahap pengembangan.',
        ],
        'cpar' => [
            'title' => 'CPAR',
            'subtitle' => 'Corrective & Preventive Action Request',
            'description' => 'Modul pengelolaan ketidaksesuaian, root cause analysis, dan verifikasi tindakan korektif/preventif sedang dalam tahap pengembangan.',
        ],
        'pest-control' => [
            'title' => 'Pest Control',
            'subtitle' => 'Pest Monitoring & Sanitation Compliance',
            'description' => 'Modul inspeksi berkala pengendalian hama, pemetaan bait station, dan tren temuan area pabrik sedang dalam tahap pengembangan.',
        ],
        'halal' => [
            'title' => 'Halal',
            'subtitle' => 'Sistem Jaminan Produk Halal (SJPH)',
            'description' => 'Modul pengelolaan bahan, matriks bahan halal, audit internal halal, dan dokumen sertifikasi halal sedang dalam tahap pengembangan.',
        ],
    ],
];
