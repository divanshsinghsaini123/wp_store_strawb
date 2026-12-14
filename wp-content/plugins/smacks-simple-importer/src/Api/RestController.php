<?php
declare(strict_types=1);

namespace SmacksSI\Api;

if (!defined('ABSPATH')) { exit; }


use SmacksSI\Adapters\CsvAdapter;
use SmacksSI\Importer\FieldMapper;
use SmacksSI\Importer\ImportRepository;
use SmacksSI\Importer\ImportCanceller;
use SmacksSI\Queue\QueueManager;
use SmacksSI\Templates\TemplateProvider;

final class RestController
{
    public const NAMESPACE = 'smackssi/v1';

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        if (function_exists('smackssi_log')) smackssi_log('Registering REST routes');

        $numericId = function ($v) { return is_numeric($v); };

        register_rest_route(self::NAMESPACE, '/upload', [
            'methods' => 'POST',
            'callback' => [$this, 'handleUpload'],
            'permission_callback' => [$this, 'checkUploadPermission'],
        ]);

        register_rest_route(self::NAMESPACE, '/preview/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getPreview'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        register_rest_route(self::NAMESPACE, '/imports', [
            'methods' => 'GET',
            'callback' => [$this, 'listImports'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route(self::NAMESPACE, '/imports/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getImport'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        register_rest_route(self::NAMESPACE, '/imports/(?P<id>\d+)/mapping', [
            'methods' => 'POST',
            'callback' => [$this, 'updateMapping'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        register_rest_route(self::NAMESPACE, '/imports/(?P<id>\d+)/start', [
            'methods' => 'POST',
            'callback' => [$this, 'startImport'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        register_rest_route(self::NAMESPACE, '/imports/(?P<id>\d+)/log', [
            'methods' => 'GET',
            'callback' => [$this, 'getLog'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        // Cancel a running import
        register_rest_route(self::NAMESPACE, '/imports/(?P<id>\d+)/cancel', [
            'methods' => 'POST',
            'callback' => [$this, 'cancelImport'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        // Pause a running import - stops scheduling new batches, lets the
        // current batch finish naturally. Status -> 'paused', resumable.
        register_rest_route(self::NAMESPACE, '/imports/(?P<id>\d+)/pause', [
            'methods' => 'POST',
            'callback' => [$this, 'pauseImport'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        // Resume a paused import - re-enqueues batches from where pause
        // left off (no re-processing of already-imported rows).
        register_rest_route(self::NAMESPACE, '/imports/(?P<id>\d+)/resume', [
            'methods' => 'POST',
            'callback' => [$this, 'resumeImport'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        // Rename an import (sets the user-editable name field)
        register_rest_route(self::NAMESPACE, '/imports/(?P<id>\d+)/rename', [
            'methods' => 'POST',
            'callback' => [$this, 'renameImport'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        // Delete the import (DELETE method)
        // Body params:
        //   - delete_entities: bool (if true, also deletes the products/posts created)
        register_rest_route(self::NAMESPACE, '/imports/(?P<id>\d+)', [
            'methods' => 'DELETE',
            'callback' => [$this, 'deleteImport'],
            'permission_callback' => [$this, 'checkImportPermission'],
            'args' => ['id' => ['validate_callback' => $numericId]],
        ]);

        // NEW: Get available CPTs
        register_rest_route(self::NAMESPACE, '/cpts', [
            'methods' => 'GET',
            'callback' => [$this, 'listCpts'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        // Environment info: WC version, brand taxonomy, etc.
        register_rest_route(self::NAMESPACE, '/environment', [
            'methods' => 'GET',
            'callback' => [$this, 'getEnvironment'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        // NEW: Templates - list available
        register_rest_route(self::NAMESPACE, '/templates', [
            'methods' => 'GET',
            'callback' => [$this, 'listTemplates'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        // NEW: Templates - download a specific one
        register_rest_route(self::NAMESPACE, '/templates/(?P<key>[a-z0-9_-]+)', [
            'methods' => 'GET',
            'callback' => [$this, 'downloadTemplate'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        // Bulk delete imports. Accepts ids[] OR a filter like 'all_empty'.
        register_rest_route(self::NAMESPACE, '/imports/bulk-delete', [
            'methods' => 'POST',
            'callback' => [$this, 'bulkDeleteImports'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route(self::NAMESPACE, '/ping', [
            'methods' => 'GET',
            'callback' => function () { return new \WP_REST_Response(['ok' => true, 'time' => time()]); },
            'permission_callback' => '__return_true',
        ]);
    }

    /**
     * Baseline gate: is this user allowed to use the importer at all?
     * Mirrors the admin-menu capability - shop managers (manage_woocommerce)
     * or site admins (manage_options). Used directly only for endpoints that
     * are not tied to a single content type (templates, environment, the CPT
     * list, and the filtered imports list).
     */
    public function checkPermission(): bool
    {
        return current_user_can('manage_woocommerce') || current_user_can('manage_options');
    }

    /**
     * Map a content type to the capability required to create or modify
     * records of that type, then check it against the current user. Site
     * admins always pass; everyone else must hold the type-specific
     * capability. This stops, for example, a shop manager whose only elevated
     * cap is manage_woocommerce from creating or changing pages, posts,
     * custom post types, or media through the importer.
     */
    public function userCanContentType(string $contentType, ?string $cptSlug = null): bool
    {
        // Site administrators can act on any content type.
        if (current_user_can('manage_options')) {
            return true;
        }

        switch ($contentType) {
            case 'product':
                // Products are WooCommerce's domain: shop managers
                // (manage_woocommerce) or anyone who can edit products.
                return current_user_can('manage_woocommerce') || current_user_can('edit_products');

            case 'media':
                return current_user_can('upload_files');

            case 'post':
                // Importing both creates and updates existing (others') posts,
                // so require publish + edit_others rather than just publish.
                return current_user_can('publish_posts') && current_user_can('edit_others_posts');

            case 'page':
                return current_user_can('publish_pages') && current_user_can('edit_others_pages');

            case 'cpt':
                // Use the registered post type's own capability mapping so the
                // check honors whatever caps that CPT was registered with.
                if ($cptSlug !== null && $cptSlug !== '' && post_type_exists($cptSlug)) {
                    $obj = get_post_type_object($cptSlug);
                    if ($obj && isset($obj->cap)) {
                        $createCap = $obj->cap->create_posts ?? ($obj->cap->edit_posts ?? 'edit_posts');
                        $editCap   = $obj->cap->edit_others_posts ?? 'edit_others_posts';
                        return current_user_can($createCap) && current_user_can($editCap);
                    }
                }
                return false;

            default:
                // Unknown type: deny (admins already returned true above).
                return false;
        }
    }

    /**
     * Permission callback for the upload endpoint. The content type is read
     * from the request (nothing is persisted yet), so authorization is checked
     * against the requested type before any file is accepted.
     */
    public function checkUploadPermission(\WP_REST_Request $request): bool
    {
        if (!$this->checkPermission()) {
            return false;
        }
        $contentType = sanitize_key((string) ($request->get_param('content_type') ?: 'product'));
        $cptSlug = $contentType === 'cpt'
            ? sanitize_key((string) $request->get_param('cpt_slug'))
            : null;
        return $this->userCanContentType($contentType, $cptSlug);
    }

    /**
     * Permission callback for every endpoint that operates on an existing
     * import record (read, preview, log, mapping, start, pause, resume,
     * cancel, rename, delete). Loads the import, reads its stored content
     * type, and checks the type-specific capability. A missing import still
     * passes the baseline check so the handler can return a clean 404 rather
     * than a misleading 403.
     */
    public function checkImportPermission(\WP_REST_Request $request): bool
    {
        if (!$this->checkPermission()) {
            return false;
        }
        $id = (int) $request['id'];
        if ($id <= 0) {
            return false;
        }
        $repo = new ImportRepository();
        $import = $repo->getImport($id);
        if (!$import) {
            // Baseline cap already confirmed; let the handler return 404.
            return true;
        }
        return $this->userCanContentType(
            (string) ($import['content_type'] ?? 'product'),
            $import['cpt_slug'] ?? null
        );
    }

    private function safe(string $endpoint, callable $fn)
    {
        if (function_exists('smackssi_log')) smackssi_log("API: {$endpoint}");

        // Buffer any stray output so it doesn't corrupt the JSON response.
        // (PHP warnings, third-party plugins echoing, etc. would otherwise
        // make the response body something like "Notice: ... {...json...}"
        // and the browser's apiFetch can't parse it.)
        ob_start();
        try {
            $result = $fn();
            $stray = ob_get_clean();
            if ($stray !== '' && function_exists('smackssi_log')) {
                smackssi_log("Stray output during {$endpoint} (suppressed): " . substr($stray, 0, 500));
            }
            return $result;
        } catch (\Throwable $e) {
            $stray = ob_get_clean();
            $msg = "API {$endpoint} crashed: " . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine();
            if (function_exists('smackssi_log')) {
                smackssi_log($msg);
                smackssi_log('Trace: ' . $e->getTraceAsString());
                if ($stray !== '') {
                    smackssi_log("Stray output before crash: " . substr($stray, 0, 500));
                }
            }
            return new \WP_Error('server_error', $msg, ['status' => 500]);
        }
    }

    public function handleUpload(\WP_REST_Request $request)
    {
        return $this->safe('upload', function () use ($request) {
            $files = $request->get_file_params();
            if (empty($files['file'])) {
                return new \WP_Error('no_file', 'No file uploaded', ['status' => 400]);
            }
            $file = $files['file'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                return new \WP_Error('upload_error', 'Upload failed: error code ' . $file['error'], ['status' => 400]);
            }
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, \SmacksSI\Adapters\AdapterFactory::SUPPORTED_EXTENSIONS, true)) {
                return new \WP_Error('bad_type', 'Unsupported file type: .' . $ext . '. Supported: CSV, XLSX, JSON, XML.', ['status' => 400]);
            }

            // Content type and optional CPT slug
            $contentType = sanitize_key($request->get_param('content_type') ?: 'product');
            if (!in_array($contentType, FieldMapper::getAllContentTypes(), true)) {
                return new \WP_Error('bad_type', 'Invalid content type', ['status' => 400]);
            }
            $cptSlug = null;
            if ($contentType === 'cpt') {
                // Custom post type requires a slug to know which CPT to write to.
                // The CPT must be public and registered on this site.
                $cptSlug = sanitize_key((string) $request->get_param('cpt_slug'));
                if ($cptSlug === '') {
                    return new \WP_Error('bad_request', 'cpt_slug parameter required for custom post type imports', ['status' => 400]);
                }
                if (!post_type_exists($cptSlug)) {
                    return new \WP_Error('not_found', "Custom post type '{$cptSlug}' is not registered on this site", ['status' => 404]);
                }
            }

            // Product imports require WooCommerce. On a site without WooCommerce
            // active (for example a clean install), stop here with a clear
            // message instead of letting the writer reach an undefined WC
            // function partway through the import.
            if ($contentType === 'product' && !class_exists('WooCommerce')) {
                return new \WP_Error(
                    'woocommerce_inactive',
                    'WooCommerce must be installed and active to import products. Activate WooCommerce, or pick a different content type.',
                    ['status' => 400]
                );
            }

            $upload_dir = wp_upload_dir();
            $target_dir = $upload_dir['basedir'] . '/smackssi';
            if (!is_dir($target_dir)) wp_mkdir_p($target_dir);

            // Use wp_handle_upload to securely move the uploaded file.
            // This validates the file, handles permissions, and returns the
            // final path on success. We override 'upload_path' to keep files
            // under our own simpleimport/ subdirectory.
            if (!function_exists('wp_handle_upload')) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }

            $upload_filter = function ($dir) use ($target_dir) {
                $dir['path'] = $target_dir;
                $dir['url']  = '';
                $dir['subdir'] = '';
                return $dir;
            };
            add_filter('upload_dir', $upload_filter);

            // WordPress's wp_check_filetype_and_ext sniffs the file's real
            // MIME using finfo, which frequently disagrees with our declared
            // MIME for JSON, XML and even CSV (saved as text/plain). We've
            // already validated the extension is in our SUPPORTED_EXTENSIONS
            // list, so we tell WP to trust the declared extension/MIME.
            $mime_check_filter = function ($data, $file, $filename, $mimes, $real_mime) use ($ext) {
                $extMimeMap = [
                    'csv'  => 'text/csv',
                    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'xml'  => 'application/xml',
                    'json' => 'application/json',
                ];
                if (isset($extMimeMap[$ext])) {
                    $data['ext']             = $ext;
                    $data['type']            = $extMimeMap[$ext];
                    $data['proper_filename'] = $filename;
                }
                return $data;
            };
            add_filter('wp_check_filetype_and_ext', $mime_check_filter, 10, 5);

            $upload_result = wp_handle_upload($file, [
                'test_form' => false,
                'mimes'     => [
                    'csv'  => 'text/csv',
                    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'xls'  => 'application/vnd.ms-excel',
                    'xml'  => 'application/xml',
                    'json' => 'application/json',
                    'txt'  => 'text/plain',
                ],
            ]);

            remove_filter('upload_dir', $upload_filter);
            remove_filter('wp_check_filetype_and_ext', $mime_check_filter, 10);

            if (isset($upload_result['error'])) {
                return new \WP_Error('move_failed', $upload_result['error'], ['status' => 500]);
            }

            $target_path = $upload_result['file'];

            $adapter = \SmacksSI\Adapters\AdapterFactory::fromFile($target_path);
            $adapter->open();
            $headers = $adapter->getHeaders();
            $sample = $adapter->getSampleRows(10);
            $total = $adapter->getTotalRows();
            $adapter->close();

            $auto_mapping = FieldMapper::autoDetect($headers, $contentType);

            $repo = new ImportRepository();
            $import_id = $repo->createImport([
                'status' => 'draft',
                'content_type' => $contentType,
                'cpt_slug' => $cptSlug,
                'source_type' => $ext,
                'source_file' => $target_path,
                'mapping' => $auto_mapping,
                'settings' => null,
                'total_rows' => $total,
            ]);

            if (function_exists('smackssi_log')) {
                smackssi_log("Upload OK: import #{$import_id} ({$contentType}" . ($cptSlug ? ":{$cptSlug}" : '') . "), {$total} rows");
            }

            return new \WP_REST_Response([
                'import_id' => $import_id,
                'content_type' => $contentType,
                'cpt_slug' => $cptSlug,
                'headers' => $headers,
                'sample' => $sample,
                'total_rows' => $total,
                'auto_mapping' => $auto_mapping,
                'target_fields' => FieldMapper::getTargetFields($contentType),
                // Surface the on-disk path so the "Import & Schedule" flow can
                // create a schedule pointing at this same file - lets the user
                // re-import without re-uploading.
                'source_file' => $target_path,
            ]);
        });
    }

    public function getPreview(\WP_REST_Request $request)
    {
        return $this->safe('preview', function () use ($request) {
            $id = (int) $request['id'];
            $repo = new ImportRepository();
            $import = $repo->getImport($id);
            if (!$import) return new \WP_Error('not_found', 'Import not found', ['status' => 404]);

            $adapter = \SmacksSI\Adapters\AdapterFactory::fromFile($import['source_file']);
            $adapter->open();
            $headers = $adapter->getHeaders();
            $sample = $adapter->getSampleRows(10);
            $adapter->close();

            $contentType = $import['content_type'] ?? 'product';
            $mapper = new FieldMapper($contentType, $import['mapping']);
            $previews = [];
            foreach ($sample as $row) {
                $model = $mapper->map($row);
                $preview = [
                    'valid' => $model->isValid(),
                    'errors' => $model->getValidationErrors(),
                ];
                // Add a few preview fields depending on type
                if (method_exists($model, 'name')) $preview['name'] = $model->name ?? '';
                $preview['title'] = property_exists($model, 'name') ? $model->name : (property_exists($model, 'title') ? $model->title : '');
                $previews[] = $preview;
            }

            $settings = is_array($import['settings'] ?? null) ? $import['settings'] : [];

            return new \WP_REST_Response([
                // Shape matches the /upload response so MappingStep can consume it directly
                'import_id' => $id,
                'headers' => $headers,
                'sample' => $sample,
                'total_rows' => (int) ($import['total_rows'] ?? count($sample)),
                'auto_mapping' => $import['mapping'],
                'mapping' => $import['mapping'],
                'content_type' => $contentType,
                'cpt_slug' => $import['cpt_slug'] ?? null,
                'preview_items' => $previews,
                'target_fields' => FieldMapper::getTargetFields($contentType),
            ]);
        });
    }

    public function listImports(\WP_REST_Request $request)
    {
        return $this->safe('listImports', function () use ($request) {
            $limit = (int) $request->get_param('limit');
            if ($limit <= 0 || $limit > 500) $limit = 100;
            $repo = new ImportRepository();
            $rows = $repo->listImports($limit);
            // Surface only imports whose content type the current user is
            // authorized for. Admins see everything; a shop manager sees only
            // the types their capabilities permit.
            if (!current_user_can('manage_options')) {
                $rows = array_values(array_filter($rows, function ($r) {
                    return $this->userCanContentType(
                        (string) ($r['content_type'] ?? 'product'),
                        $r['cpt_slug'] ?? null
                    );
                }));
            }
            return new \WP_REST_Response($rows);
        });
    }

    public function getImport(\WP_REST_Request $request)
    {
        return $this->safe('getImport', function () use ($request) {
            $id = (int) $request['id'];
            $repo = new ImportRepository();
            $import = $repo->getImport($id);
            if (!$import) return new \WP_Error('not_found', 'Import not found', ['status' => 404]);
            return new \WP_REST_Response($import);
        });
    }

    public function updateMapping(\WP_REST_Request $request)
    {
        return $this->safe('updateMapping', function () use ($request) {
            $id = (int) $request['id'];
            $mapping = $request->get_param('mapping');
            if (!is_array($mapping)) return new \WP_Error('bad_mapping', 'Mapping must be an object', ['status' => 400]);
            $clean = [];
            foreach ($mapping as $target => $source) {
                if (is_string($target) && is_string($source)) {
                    // Allow meta: and tax: prefixed keys to pass through
                    $key = preg_match('/^(meta|tax):/', $target) ? $target : sanitize_key($target);
                    $clean[$key] = sanitize_text_field($source);
                }
            }
            $repo = new ImportRepository();
            $patch = ['mapping' => $clean];

            // Update-mode + match-key (optional params - default to the queue's defaults)
            $importMode = $request->get_param('import_mode');
            $matchKey   = $request->get_param('match_key');
            $existing = $repo->getImport($id);
            $existingSettings = is_array($existing['settings'] ?? null) ? $existing['settings'] : [];
            $newSettings = $existingSettings;
            $changed = false;

            if (is_string($importMode) && in_array($importMode, [
                \SmacksSI\Importer\ImportMode::INSERT_ONLY,
                \SmacksSI\Importer\ImportMode::UPDATE_INSERT,
                \SmacksSI\Importer\ImportMode::UPDATE_SKIP,
            ], true)) {
                $newSettings['import_mode'] = $importMode;
                $changed = true;
            }
            if (is_string($matchKey) && $matchKey !== '') {
                $newSettings['match_key'] = sanitize_key($matchKey);
                $changed = true;
            }
            // Batch size - clamped to safe bounds, also stored as the user's
            // last-used default so future imports inherit their preference.
            $batchSize = $request->get_param('batch_size');
            if ($batchSize !== null && $batchSize !== '') {
                $bs = (int) $batchSize;
                if ($bs >= \SmacksSI\Queue\QueueManager::MIN_BATCH_SIZE
                    && $bs <= \SmacksSI\Queue\QueueManager::MAX_BATCH_SIZE) {
                    $newSettings['batch_size'] = $bs;
                    update_option('smackssi_default_batch_size', $bs);
                    $changed = true;
                }
            }
            if ($changed) {
                $patch['settings'] = $newSettings;
            }

            $repo->updateImport($id, $patch);
            return new \WP_REST_Response(['ok' => true, 'mapping' => $clean]);
        });
    }

    public function startImport(\WP_REST_Request $request)
    {
        return $this->safe('startImport', function () use ($request) {
            $id = (int) $request['id'];
            $repo = new ImportRepository();
            $import = $repo->getImport($id);
            if (!$import) return new \WP_Error('not_found', 'Import not found', ['status' => 404]);

            $contentType = $import['content_type'] ?? 'product';
            $required = $contentType === 'product' ? 'name' : ($contentType === 'media' ? 'url' : 'title');
            if (empty($import['mapping']) || empty($import['mapping'][$required])) {
                return new \WP_Error('bad_mapping', "Required field '{$required}' must be mapped", ['status' => 400]);
            }
            (new QueueManager())->enqueueImport($id);
            return new \WP_REST_Response(['ok' => true, 'status' => 'queued']);
        });
    }

    public function getLog(\WP_REST_Request $request)
    {
        return $this->safe('getLog', function () use ($request) {
            $id = (int) $request['id'];
            $since = (int) $request->get_param('since');
            $limit = (int) $request->get_param('limit');
            if ($limit <= 0 || $limit > 500) $limit = 200;
            $repo = new ImportRepository();
            return new \WP_REST_Response($repo->getLog($id, $limit, $since));
        });
    }

    public function cancelImport(\WP_REST_Request $request)
    {
        return $this->safe('cancelImport', function () use ($request) {
            $id = (int) $request['id'];
            $ok = (new ImportCanceller())->cancel($id);
            if (!$ok) return new \WP_Error('not_found', 'Import not found', ['status' => 404]);
            return new \WP_REST_Response(['ok' => true, 'status' => 'cancelled']);
        });
    }

    /**
     * Pause a running import. Only valid for status='running' or 'pending'.
     * Current batch finishes naturally; subsequent batches will see paused
     * status when they fire and exit cleanly without processing.
     */
    public function pauseImport(\WP_REST_Request $request)
    {
        return $this->safe('pauseImport', function () use ($request) {
            $id = (int) $request['id'];
            $repo = new ImportRepository();
            $import = $repo->getImport($id);
            if (!$import) return new \WP_Error('not_found', 'Import not found', ['status' => 404]);
            if (!in_array($import['status'], ['running', 'pending'], true)) {
                return new \WP_Error('bad_state', 'Only running imports can be paused (current status: ' . $import['status'] . ')', ['status' => 400]);
            }
            $repo->updateImport($id, ['status' => 'paused']);
            if (function_exists('smackssi_log')) {
                smackssi_log("Paused import #{$id} at row " . ($import['processed_rows'] ?? 0) . "/" . ($import['total_rows'] ?? 0));
            }
            return new \WP_REST_Response(['ok' => true, 'status' => 'paused']);
        });
    }

    /**
     * Resume a paused import. Re-enqueues batches starting from the next
     * unprocessed row (no re-processing of already-imported records).
     */
    public function resumeImport(\WP_REST_Request $request)
    {
        return $this->safe('resumeImport', function () use ($request) {
            $id = (int) $request['id'];
            $ok = (new \SmacksSI\Queue\QueueManager())->resumeImport($id);
            if (!$ok) {
                return new \WP_Error('bad_state', 'Only paused imports can be resumed', ['status' => 400]);
            }
            return new \WP_REST_Response(['ok' => true, 'status' => 'running']);
        });
    }

    /**
     * Rename an import. Accepts a `name` body param (string, max ~150 chars).
     * Pass empty string or null to clear the custom name (UI falls back to
     * the system label "Original Import" / "Reimport of [parent]").
     */
    public function renameImport(\WP_REST_Request $request)
    {
        return $this->safe('renameImport', function () use ($request) {
            $id = (int) $request['id'];
            $name = $request->get_param('name');
            $repo = new ImportRepository();
            $import = $repo->getImport($id);
            if (!$import) return new \WP_Error('not_found', 'Import not found', ['status' => 404]);

            // Empty string -> clear back to system label
            if ($name === '' || $name === null) {
                $clean = null;
            } else {
                $clean = sanitize_text_field((string) $name);
                // Cap at 200 chars to match the column definition with a small buffer
                if (strlen($clean) > 200) $clean = substr($clean, 0, 200);
            }

            $repo->updateImport($id, ['name' => $clean]);
            return new \WP_REST_Response(['ok' => true, 'name' => $clean]);
        });
    }

    public function deleteImport(\WP_REST_Request $request)
    {
        return $this->safe('deleteImport', function () use ($request) {
            $id = (int) $request['id'];
            $deleteEntities = (bool) $request->get_param('delete_entities');
            $canceller = new ImportCanceller();

            if ($deleteEntities) {
                // Returns immediately - actual deletion runs in background.
                // UI polls the same /imports/{id} endpoint for progress.
                $total = $canceller->startDeleteWithEntities($id);
                return new \WP_REST_Response([
                    'ok' => true,
                    'mode' => 'deleting',
                    'total_entities' => $total,
                ]);
            }

            $ok = $canceller->deleteRecord($id);
            if (!$ok) return new \WP_Error('not_found', 'Import not found', ['status' => 404]);
            return new \WP_REST_Response(['ok' => true, 'mode' => 'deleted_record']);
        });
    }

    /**
     * Bulk-delete import records. Supports two modes:
     *
     *   ids[]: [1,2,3]                  -> delete these specific records
     *   filter: 'empty'                 -> delete all records with 0 rows total
     *   filter: 'empty_scheduled'       -> delete only scheduled-run records with 0 rows
     // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
     *   filter: 'all_completed_empty'   -> all completed records with 0 imports
     // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
     *
     * delete_entities (bool): if true, also deletes the products/posts each
     * import currently owns (slow! kicks off background delete jobs per import).
     * If false (default), only removes import records from history.
     // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
     *
     // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
     * For safety, this endpoint operates on records ONLY by default - bulk
     * entity deletion across 400 imports would take a long time and is risky.
     * Single-import deletion is still the right path for "delete record + items".
     */
    public function bulkDeleteImports(\WP_REST_Request $request)
    // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    {
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $this->safe('bulkDeleteImports', function () use ($request) {
            global $wpdb;
            $ids = $request->get_param('ids');
            $filter = $request->get_param('filter');
            $deleteEntities = (bool) $request->get_param('delete_entities');

            // Table names are constructed from $wpdb->prefix (trusted) plus
            // hard-coded suffixes, so interpolating them in SQL is safe.
            // WP's $wpdb->prepare() cannot parameterize table names, so we
            // intentionally use interpolation. All user-supplied values
            // (the IDs in the IN clauses) ARE passed through prepare().
            $imports_table = $wpdb->prefix . 'smackssi_imports';
            $idmap_table   = $wpdb->prefix . 'smackssi_id_map';
            $log_table     = $wpdb->prefix . 'smackssi_log';

            $targetIds = [];

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter
            if (is_array($ids) && !empty($ids)) {
                // Specific IDs
                $targetIds = array_map('intval', array_filter($ids, 'is_numeric'));
            } elseif (is_string($filter) && $filter !== '') {
                // Filter-based bulk
                if ($filter === 'empty') {
                    $targetIds = array_map('intval', $wpdb->get_col(
                        "SELECT id FROM {$imports_table}
                         WHERE total_rows = 0 AND success_rows = 0 AND updated_rows = 0"
                    ));
                } elseif ($filter === 'empty_scheduled') {
                    $targetIds = array_map('intval', $wpdb->get_col(
                        "SELECT id FROM {$imports_table}
                         WHERE name LIKE 'Scheduled run:%'
                           AND total_rows = 0 AND success_rows = 0 AND updated_rows = 0"
                    ));
                } elseif ($filter === 'all_completed_empty') {
                    $targetIds = array_map('intval', $wpdb->get_col(
                        "SELECT id FROM {$imports_table}
                         WHERE status = 'completed'
                           AND total_rows = 0 AND success_rows = 0 AND updated_rows = 0"
                    ));
                } else {
                    return new \WP_Error('bad_filter', "Unknown filter: {$filter}", ['status' => 400]);
                }
            } else {
                return new \WP_Error('no_targets', 'No ids or filter provided', ['status' => 400]);
            }
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter

            if (empty($targetIds)) {
                return new \WP_REST_Response([
                    'ok' => true,
                    'deleted_count' => 0,
                    'message' => 'No matching imports to delete',
                ]);
            }

            // Hard cap: never bulk-delete more than 1000 in one request to avoid
            // exhausting server resources / timing out
            if (count($targetIds) > 1000) {
                $targetIds = array_slice($targetIds, 0, 1000);
            }

            // Type-specific authorization: a non-admin (e.g. a shop manager)
            // may only delete imports whose content type their capabilities
            // permit. Admins (manage_options) pass everything untouched.
            if (!current_user_can('manage_options') && !empty($targetIds)) {
                $ph = implode(',', array_fill(0, count($targetIds), '%d'));
                // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter
                $typeRows = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT id, content_type, cpt_slug FROM {$imports_table} WHERE id IN ({$ph})",
                        $targetIds
                    ),
                    ARRAY_A
                ) ?: [];
                // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter
                $allowed = [];
                foreach ($typeRows as $tr) {
                    if ($this->userCanContentType((string) ($tr['content_type'] ?? 'product'), $tr['cpt_slug'] ?? null)) {
                        $allowed[] = (int) $tr['id'];
                    }
                }
                $targetIds = $allowed;
                if (empty($targetIds)) {
                    return new \WP_REST_Response([
                        'ok' => true,
                        'deleted_count' => 0,
                        'message' => 'No imports you are permitted to delete matched.',
                    ]);
                }
            }

            $deletedRecords = 0;
            $entityJobsStarted = 0;

            if ($deleteEntities) {
                // Slower path: kick off background delete for each import.
                // We don't await - the UI sees these dropping off the list over time.
                $canceller = new ImportCanceller();
                foreach ($targetIds as $id) {
                    try {
                        $canceller->startDeleteWithEntities($id);
                        $entityJobsStarted++;
                    } catch (\Throwable $e) {
                        // Continue even if one fails - others may succeed
                        if (function_exists('smackssi_log')) {
                            smackssi_log("bulkDelete: startDeleteWithEntities failed for #{$id}: " . $e->getMessage());
                        }
                    }
                }
                return new \WP_REST_Response([
                    'ok' => true,
                    'mode' => 'deleting_with_entities',
                    'deleted_count' => $entityJobsStarted,
                    'message' => "Started entity-deletion for {$entityJobsStarted} imports. Records will disappear as their cleanup completes.",
                ]);
            }

            // Fast path: record-only deletion via a single bulk SQL.
            // Use prepared placeholders for the IN clause. Table names are
            // safe interpolated values (from $wpdb->prefix); the IDs are
            // properly parameterized via $wpdb->prepare().
            $placeholders = implode(',', array_fill(0, count($targetIds), '%d'));
            $params = $targetIds;

            // Delete from related tables first to avoid foreign-key orphans
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query($wpdb->prepare("DELETE FROM {$log_table} WHERE import_id IN ({$placeholders})", $params));
            $wpdb->query($wpdb->prepare("DELETE FROM {$idmap_table} WHERE import_id IN ({$placeholders})", $params));
            $deletedRecords = (int) $wpdb->query($wpdb->prepare(
                "DELETE FROM {$imports_table} WHERE id IN ({$placeholders})",
                $params
            ));
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter

            if (function_exists('smackssi_log')) {
                smackssi_log("bulkDelete: removed {$deletedRecords} import records (record-only)");
            }

            return new \WP_REST_Response([
                'ok' => true,
                'mode' => 'deleted_records',
                'deleted_count' => $deletedRecords,
                'message' => "Removed {$deletedRecords} import records from history. Any items they imported remain in your store.",
            ]);
        });
    }


    public function listCpts()
    {
        return $this->safe('listCpts', function () {
            $types = get_post_types(['public' => true, '_builtin' => false], 'objects');
            $out = [];
            foreach ($types as $slug => $obj) {
                // Skip WooCommerce types - they have a dedicated path
                if (in_array($slug, ['product', 'product_variation', 'shop_order', 'shop_coupon'], true)) {
                    continue;
                }
                $out[] = [
                    'slug' => $slug,
                    'label' => $obj->labels->name ?? $slug,
                    'taxonomies' => get_object_taxonomies($slug),
                ];
            }
            return new \WP_REST_Response($out);
        });
    }

    /**
     * Detect what's installed: WC version, brand plugin, ACF, etc.
     * The UI uses this to show users which features will work on their site.
     */
    public function getEnvironment()
    {
        return $this->safe('getEnvironment', function () {
            $wc_version = defined('WC_VERSION') ? WC_VERSION : null;

            // Brand detection: same priority order the writer uses
            $brand_candidates = [
                'product_brand' => 'WooCommerce Brands (native)',
                'pwb-brand' => 'Perfect Brands for WooCommerce',
                'yith_product_brand' => 'YITH WooCommerce Brands Add-On',
                'berocket_brand' => 'WooCommerce Brands by BeRocket',
            ];
            $brand_taxonomy = null;
            $brand_provider = null;
            foreach ($brand_candidates as $tax => $name) {
                if (taxonomy_exists($tax)) {
                    $brand_taxonomy = $tax;
                    $brand_provider = $name;
                    break;
                }
            }

            return new \WP_REST_Response([
                'wp_version' => get_bloginfo('version'),
                'wc_version' => $wc_version,
                'wc_active' => class_exists('\WooCommerce'),
                'brands' => [
                    'supported' => $brand_taxonomy !== null,
                    'taxonomy' => $brand_taxonomy,
                    'provider' => $brand_provider,
                    'fallback_message' => $brand_taxonomy === null
                        ? 'No brand plugin detected. Brand values will be added as a "Brand" attribute on each product.'
                        : null,
                ],
                'yoast' => [
                    // Yoast SEO is detected via its main constant or class. We don't
                    // care about the exact version - any 14.x+ has the same _yoast_wpseo_* meta keys.
                    'supported' => defined('WPSEO_VERSION') || class_exists('\WPSEO_Options'),
                    'version' => defined('WPSEO_VERSION') ? WPSEO_VERSION : null,
                ],
                // The set of update-mode behaviors the UI should offer
                'import_modes' => \SmacksSI\Importer\ImportMode::listModes(),
                // Match keys per content type - what fields can identify "this row
                // is the same record we imported before"
                'match_keys' => \SmacksSI\Importer\RecordMatcher::MATCH_KEYS_BY_TYPE,
                // Batch size config + the user's last-used default (or system default if never set)
                'batch_size' => [
                    'default' => (int) get_option('smackssi_default_batch_size', \SmacksSI\Queue\QueueManager::DEFAULT_BATCH_SIZE),
                    'min'     => \SmacksSI\Queue\QueueManager::MIN_BATCH_SIZE,
                    'max'     => \SmacksSI\Queue\QueueManager::MAX_BATCH_SIZE,
                    'presets' => [
                        ['value' => 10,  'label' => 'Small',  'description' => 'Safer for shared hosting, slower overall'],
                        ['value' => 50,  'label' => 'Medium', 'description' => 'Balanced - good default for most servers'],
                        ['value' => 200, 'label' => 'Large',  'description' => 'Faster - requires a capable server'],
                    ],
                ],
                'hpos' => class_exists('\Automattic\WooCommerce\Utilities\OrderUtil')
                    && method_exists('\Automattic\WooCommerce\Utilities\OrderUtil', 'custom_orders_table_usage_is_enabled')
                    && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(),
            ]);
        });
    }


    public function listTemplates()
    {
        return $this->safe('listTemplates', function () {
            return new \WP_REST_Response(TemplateProvider::listTemplates());
        });
    }

    public function downloadTemplate(\WP_REST_Request $request)
    {
        $key = $request['key'];
        $tpl = TemplateProvider::getTemplate($key);
        if ($tpl === null) {
            return new \WP_Error('not_found', 'Template not found', ['status' => 404]);
        }
        [$bytes, $mime, $ext] = $tpl;

        // Bypass WP_REST_Response so the body isn't JSON-encoded
        if (!headers_sent()) {
            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . $key . '.' . $ext . '"');
            header('Content-Length: ' . strlen($bytes));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-cache, must-revalidate');
        }
        // Output raw template file bytes (CSV, XLSX, or XML) for direct
        // download. Escaping would corrupt the binary content. The bytes
        // come from server-side constant template data, not user input.
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $bytes;
        exit;
    }

}
