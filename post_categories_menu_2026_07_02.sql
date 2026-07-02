START TRANSACTION;

UPDATE _postcategories
SET PostCategoryName = 'Jenis Layanan',
    PostCategoryLabel = '#00c0ef',
    IsShowEditor = 1,
    IsAllowExternalURL = 0,
    IsDocumentOnly = 0
WHERE PostCategoryID = 4;

INSERT INTO _postcategories (
    PostCategoryID,
    PostCategoryName,
    PostCategoryLabel,
    IsShowEditor,
    IsAllowExternalURL,
    IsDocumentOnly
)
SELECT 4, 'Jenis Layanan', '#00c0ef', 1, 0, 0
WHERE NOT EXISTS (
    SELECT 1 FROM _postcategories WHERE PostCategoryID = 4
);

UPDATE _postcategories
SET PostCategoryName = 'Edukasi Kesehatan',
    PostCategoryLabel = '#39cccc',
    IsShowEditor = 1,
    IsAllowExternalURL = 0,
    IsDocumentOnly = 0
WHERE PostCategoryID = 6;

INSERT INTO _postcategories (
    PostCategoryID,
    PostCategoryName,
    PostCategoryLabel,
    IsShowEditor,
    IsAllowExternalURL,
    IsDocumentOnly
)
SELECT 6, 'Edukasi Kesehatan', '#39cccc', 1, 0, 0
WHERE NOT EXISTS (
    SELECT 1 FROM _postcategories WHERE PostCategoryID = 6
);

UPDATE _postcategories
SET PostCategoryName = 'PPID',
    PostCategoryLabel = '#605ca8',
    IsShowEditor = 1,
    IsAllowExternalURL = 0,
    IsDocumentOnly = 0
WHERE PostCategoryID = 7;

INSERT INTO _postcategories (
    PostCategoryID,
    PostCategoryName,
    PostCategoryLabel,
    IsShowEditor,
    IsAllowExternalURL,
    IsDocumentOnly
)
SELECT 7, 'PPID', '#605ca8', 1, 0, 0
WHERE NOT EXISTS (
    SELECT 1 FROM _postcategories WHERE PostCategoryID = 7
);

UPDATE _postcategories
SET PostCategoryName = 'Jadwal Dokter',
    PostCategoryLabel = '#3c8dbc',
    IsShowEditor = 1,
    IsAllowExternalURL = 0,
    IsDocumentOnly = 0
WHERE PostCategoryID = 8;

INSERT INTO _postcategories (
    PostCategoryID,
    PostCategoryName,
    PostCategoryLabel,
    IsShowEditor,
    IsAllowExternalURL,
    IsDocumentOnly
)
SELECT 8, 'Jadwal Dokter', '#3c8dbc', 1, 0, 0
WHERE NOT EXISTS (
    SELECT 1 FROM _postcategories WHERE PostCategoryID = 8
);

COMMIT;
