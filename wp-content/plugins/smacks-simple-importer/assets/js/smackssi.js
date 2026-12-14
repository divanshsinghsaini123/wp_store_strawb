/**
 * Smacks! Simple Importer admin app.
 *
 * Plain JS, no JSX. Uses WordPress globals (wp.element, wp.components, wp.apiFetch).
 * No build step required.
 *
 * Steps:
 *   1. Tab (Imports | Templates)
 *   2. Choose content type (Products / Posts / Pages / CPT / Media)
 *   3. Upload CSV
 *   4. Map fields
 *   5. Watch progress
 */
(function () {
    'use strict';

    if (!window.wp || !wp.element) {
        console.error('Smacks! Simple Importer: wp.element not available');
        return;
    }

    var el = wp.element.createElement;
    var useState = wp.element.useState;
    var useEffect = wp.element.useEffect;
    var useRef = wp.element.useRef;
    var createRoot = wp.element.createRoot;
    var render = wp.element.render;

    var Button = wp.components.Button;
    var Spinner = wp.components.Spinner;
    var SelectControl = wp.components.SelectControl;
    var Notice = wp.components.Notice;

    var apiFetch = wp.apiFetch;

    if (window.SmacksSIData && window.SmacksSIData.nonce) {
        apiFetch.use(apiFetch.createNonceMiddleware(window.SmacksSIData.nonce));
    }

    var NS = '/smackssi/v1';

    // ============== API ==============
    var api = {
        upload: function (file, contentType, cptSlug) {
            var fd = new FormData();
            fd.append('file', file);
            fd.append('content_type', contentType);
            if (cptSlug) fd.append('cpt_slug', cptSlug);
            return apiFetch({ path: NS + '/upload', method: 'POST', body: fd });
        },
        updateMapping: function (id, mapping, importMode, matchKey, batchSize) {
            var data = { mapping: mapping };
            if (importMode) data.import_mode = importMode;
            if (matchKey) data.match_key = matchKey;
            if (batchSize) data.batch_size = batchSize;
            return apiFetch({ path: NS + '/imports/' + id + '/mapping', method: 'POST', data: data });
        },
        startImport: function (id) {
            return apiFetch({ path: NS + '/imports/' + id + '/start', method: 'POST' });
        },
        getImport: function (id) {
            return apiFetch({ path: NS + '/imports/' + id });
        },
        listImports: function () {
            return apiFetch({ path: NS + '/imports' });
        },
        getLog: function (id, opts) {
            opts = opts || {};
            var q = [];
            if (opts.since) q.push('since=' + encodeURIComponent(opts.since));
            if (opts.limit) q.push('limit=' + encodeURIComponent(opts.limit));
            var qs = q.length ? '?' + q.join('&') : '';
            return apiFetch({ path: NS + '/imports/' + id + '/log' + qs });
        },
        getPreview: function (id) {
            return apiFetch({ path: NS + '/preview/' + id });
        },
        cancelImport: function (id) {
            return apiFetch({ path: NS + '/imports/' + id + '/cancel', method: 'POST' });
        },
        pauseImport: function (id) {
            return apiFetch({ path: NS + '/imports/' + id + '/pause', method: 'POST' });
        },
        resumeImport: function (id) {
            return apiFetch({ path: NS + '/imports/' + id + '/resume', method: 'POST' });
        },
        renameImport: function (id, name) {
            return apiFetch({ path: NS + '/imports/' + id + '/rename', method: 'POST', data: { name: name } });
        },
        deleteImport: function (id, deleteEntities) {
            return apiFetch({
                path: NS + '/imports/' + id,
                method: 'DELETE',
                data: { delete_entities: !!deleteEntities },
            });
        },
        bulkDeleteImports: function (params) {
            // params: { ids: [1,2,3] } OR { filter: 'empty' } / { filter: 'empty_scheduled' }
            // Optional: delete_entities: true to also delete the products/posts
            return apiFetch({
                path: NS + '/imports/bulk-delete',
                method: 'POST',
                data: params,
            });
        },
        listCpts: function () {
            return apiFetch({ path: NS + '/cpts' });
        },
        getEnvironment: function () {
            return apiFetch({ path: NS + '/environment' });
        },
        listTemplates: function () {
            return apiFetch({ path: NS + '/templates' });
        },
        templateUrl: function (key) {
            // Direct URL since the response is binary CSV, not JSON
            return window.SmacksSIData.restUrl + '/templates/' + key + '?_wpnonce=' + window.SmacksSIData.nonce;
        },
    };

    // ============== TARGET FIELDS PER CONTENT TYPE ==============
    var FIELDS_BY_TYPE = {
        product: [
            { value: 'name', label: 'Product name *', required: true },
            { value: 'sku', label: 'SKU' },
            { value: 'description', label: 'Description' },
            { value: 'short_description', label: 'Short description' },
            { value: 'regular_price', label: 'Regular price' },
            { value: 'sale_price', label: 'Sale price' },
            { value: 'stock_quantity', label: 'Stock quantity' },
            { value: 'images', label: 'Images (URLs)' },
            { value: 'categories', label: 'Categories' },
            { value: 'tags', label: 'Tags' },
            { value: 'brands', label: 'Brands' },
            { value: 'status', label: 'Status' },
        ],
        post: [
            { value: 'title', label: 'Title *', required: true },
            { value: 'content', label: 'Content' },
            { value: 'excerpt', label: 'Excerpt' },
            { value: 'slug', label: 'Slug' },
            { value: 'status', label: 'Status' },
            { value: 'author', label: 'Author' },
            { value: 'date', label: 'Date' },
            { value: 'categories', label: 'Categories' },
            { value: 'tags', label: 'Tags' },
            { value: 'featured_image', label: 'Featured image' },
        ],
        page: [
            { value: 'title', label: 'Title *', required: true },
            { value: 'content', label: 'Content' },
            { value: 'excerpt', label: 'Excerpt' },
            { value: 'slug', label: 'Slug' },
            { value: 'status', label: 'Status' },
            { value: 'parent_slug', label: 'Parent (slug)' },
            { value: 'template', label: 'Page template' },
            { value: 'menu_order', label: 'Menu order' },
            { value: 'featured_image', label: 'Featured image' },
        ],
        cpt: [
            { value: 'title', label: 'Title *', required: true },
            { value: 'content', label: 'Content' },
            { value: 'excerpt', label: 'Excerpt' },
            { value: 'slug', label: 'Slug' },
            { value: 'status', label: 'Status' },
            { value: 'author', label: 'Author' },
            { value: 'date', label: 'Date' },
            { value: 'featured_image', label: 'Featured image' },
        ],
        media: [
            { value: 'url', label: 'File URL *', required: true },
            { value: 'title', label: 'Title' },
            { value: 'alt_text', label: 'Alt text' },
            { value: 'caption', label: 'Caption' },
            { value: 'description', label: 'Description' },
            { value: 'parent_id', label: 'Attach to post ID' },
        ],
    };

    /**
     * Yoast SEO fields. Appended to product/post/page/cpt field lists only when
     * Yoast is detected at runtime (env.yoast.supported === true). All values
     * are stored as post meta with the matching _yoast_wpseo_* key.
     */
    var YOAST_FIELDS = [
        // Core SEO group
        { value: 'yoast_title', label: 'SEO title', group: 'yoast', hint: 'Overrides the page <title> tag' },
        { value: 'yoast_metadesc', label: 'Meta description', group: 'yoast', hint: 'Search-result snippet' },
        { value: 'yoast_focuskw', label: 'Focus keyword', group: 'yoast' },
        { value: 'yoast_canonical', label: 'Canonical URL', group: 'yoast', hint: 'Use to point duplicate content at the original' },
        { value: 'yoast_noindex', label: 'Noindex', group: 'yoast', hint: '1 = hide from search, 2 = force index, blank = site default' },
        // Social/OpenGraph group
        { value: 'yoast_og_title', label: 'Facebook title', group: 'yoast_social' },
        { value: 'yoast_og_description', label: 'Facebook description', group: 'yoast_social' },
        { value: 'yoast_og_image', label: 'Facebook image URL', group: 'yoast_social' },
        { value: 'yoast_twitter_title', label: 'Twitter / X title', group: 'yoast_social' },
        { value: 'yoast_twitter_description', label: 'Twitter / X description', group: 'yoast_social' },
        { value: 'yoast_twitter_image', label: 'Twitter / X image URL', group: 'yoast_social' },
    ];

    /**
     * The content types that get Yoast fields appended.
     * Media doesn't use Yoast post-meta, so skip there.
     */
    var YOAST_APPLICABLE = ['product', 'post', 'page', 'cpt'];

    /**
     * Display metadata for each field group. Used to render the small
     * section headers between groups.
     */
    var GROUP_META = {
        yoast: {
            label: 'Yoast SEO',
            icon: '🔍',
            subtitle: 'Search engine title & description'
        },
        yoast_social: {
            label: 'Yoast SEO — social',
            icon: '🌐',
            subtitle: 'Facebook / X share previews'
        }
    };

    /**
     * Get the field list for a content type. When Yoast SEO is active on
     * the site, its meta fields are appended for content types that benefit
     * from SEO metadata (everything except media).
     */
    function getFieldsForType(contentType, env) {
        var base = FIELDS_BY_TYPE[contentType] || FIELDS_BY_TYPE.product;
        if (env && env.yoast && env.yoast.supported && YOAST_APPLICABLE.indexOf(contentType) !== -1) {
            return base.concat(YOAST_FIELDS);
        }
        return base;
    }

    /**
     * Whitelist-sanitize HTML for preview rendering. Strips dangerous tags
     * (<script>, <iframe>, event handlers like onclick) but keeps safe
     * formatting tags so the preview faithfully shows what HTML in user
     * templates will produce after import.
     *
     * Tags allowed: b, strong, i, em, u, br, p, div, span, a, h1-h6, ul, ol,
     * li, blockquote, code, pre, hr, img, small.
     * Attributes allowed on those tags: href (for a), src/alt (for img), and
     * basic style attribute - everything else stripped.
     */
    function stripDangerousHtml(html) {
        if (!html) return '';
        // Use the browser's parser to do the heavy lifting, then walk the tree
        // and remove anything not on the whitelist.
        var doc = document.implementation.createHTMLDocument('');
        doc.body.innerHTML = String(html);

        var allowedTags = {
            B: 1, STRONG: 1, I: 1, EM: 1, U: 1, BR: 1, P: 1, DIV: 1, SPAN: 1,
            A: 1, H1: 1, H2: 1, H3: 1, H4: 1, H5: 1, H6: 1, UL: 1, OL: 1,
            LI: 1, BLOCKQUOTE: 1, CODE: 1, PRE: 1, HR: 1, IMG: 1, SMALL: 1
        };
        var allowedAttrs = { href: 1, src: 1, alt: 1, title: 1, style: 1 };

        // Walk and clean. We use a TreeWalker to iterate all elements.
        var toRemove = [];
        var walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_ELEMENT, null);
        var node;
        while ((node = walker.nextNode())) {
            if (!allowedTags[node.tagName]) {
                // Unwrap rather than nuke - we still want any text inside,
                // just not the dangerous wrapper element. Replace the node
                // with its text content (children would need recursive handling
                // which is what the walker covers in subsequent iterations).
                toRemove.push(node);
                continue;
            }
            // Strip all attributes not on the whitelist
            for (var i = node.attributes.length - 1; i >= 0; i--) {
                var attr = node.attributes[i];
                if (!allowedAttrs[attr.name.toLowerCase()]) {
                    node.removeAttribute(attr.name);
                }
                // Even allowed attributes get sanitized for javascript: URLs
                if ((attr.name === 'href' || attr.name === 'src') &&
                    /^\s*(javascript|data|vbscript):/i.test(attr.value)) {
                    node.removeAttribute(attr.name);
                }
            }
        }
        toRemove.forEach(function (el) {
            // Replace dangerous element with its text content
            if (el.parentNode) {
                var text = document.createTextNode(el.textContent || '');
                el.parentNode.replaceChild(text, el);
            }
        });
        return doc.body.innerHTML;
    }


    var CONTENT_TYPES = [
        { value: 'product', label: 'Products', icon: '🛒', desc: 'WooCommerce products' },
        { value: 'post', label: 'Posts', icon: '📝', desc: 'Blog posts' },
        { value: 'page', label: 'Pages', icon: '📄', desc: 'WordPress pages' },
        { value: 'cpt', label: 'Custom post type', icon: '🧩', desc: 'Any registered CPT' },
        { value: 'media', label: 'Media', icon: '🖼️', desc: 'Images and files' },
    ];

    // ============== CONTENT TYPE CHOOSER ==============
    function ContentTypeStep(props) {
        var cptsState = useState(null);
        var cpts = cptsState[0];
        var setCpts = cptsState[1];

        var selectedState = useState('product');
        var selected = selectedState[0];
        var setSelected = selectedState[1];

        var cptState = useState('');
        var cptSlug = cptState[0];
        var setCptSlug = cptState[1];

        useEffect(function () {
            api.listCpts().then(setCpts).catch(function () { setCpts([]); });
        }, []);

        function handleContinue() {
            if (selected === 'cpt' && !cptSlug) return;
            props.onChosen(selected, selected === 'cpt' ? cptSlug : null);
        }

        var cptOptions = [{ value: '', label: '— Pick a CPT —' }];
        if (cpts) {
            cpts.forEach(function (cpt) {
                cptOptions.push({ value: cpt.slug, label: cpt.label + ' (' + cpt.slug + ')' });
            });
        }

        return el('div', { className: 'simpleimport-card' },
            el('h2', null, 'What are you importing?'),
            el('p', null, 'Pick the content type. Each type has its own field set and writer.'),

            el('div', { className: 'simpleimport-type-grid' },
                CONTENT_TYPES.map(function (t) {
                    var isSelected = selected === t.value;
                    return el('div', {
                        key: t.value,
                        className: 'simpleimport-type-card' + (isSelected ? ' selected' : ''),
                        onClick: function () { setSelected(t.value); }
                    },
                        el('div', { className: 'simpleimport-type-icon' }, t.icon),
                        el('div', { className: 'simpleimport-type-label' }, t.label),
                        el('div', { className: 'simpleimport-type-desc' }, t.desc)
                    );
                })
            ),

            selected === 'cpt' && el('div', { style: { marginTop: 16 } },
                cpts === null
                    ? el(Spinner)
                    : (cpts.length === 0
                        ? el(Notice, { status: 'warning', isDismissible: false },
                            'No custom post types found. Activate a plugin or theme that registers a CPT.')
                        : el(SelectControl, {
                            label: 'Custom Post Type',
                            value: cptSlug,
                            options: cptOptions,
                            onChange: setCptSlug,
                            __nextHasNoMarginBottom: true,
                        }))
            ),

            el('div', { style: { marginTop: 20, display: 'flex', gap: 12 } },
                el(Button, {
                    variant: 'primary',
                    onClick: handleContinue,
                    disabled: selected === 'cpt' && !cptSlug,
                }, 'Continue'),
                el(Button, { variant: 'tertiary', onClick: props.onCancel }, 'Cancel')
            )
        );
    }

    // ============== UPLOAD STEP ==============
    // Accepts CSV, XLSX, XML, and JSON files via local upload.
    function UploadStep(props) {
        var uploading = useState(false); var setUploading = uploading[1]; uploading = uploading[0];
        var error = useState(null); var setError = error[1]; error = error[0];
        var dragging = useState(false); var setDragging = dragging[1]; dragging = dragging[0];
        var inputRef = useRef(null);

        function handleFile(file) {
            if (!file) return;
            var name = file.name.toLowerCase();
            var supported = ['.csv', '.xlsx', '.xml', '.json'];
            var ok = false;
            for (var i = 0; i < supported.length; i++) {
                if (name.endsWith(supported[i])) { ok = true; break; }
            }
            if (!ok) {
                setError('Unsupported file type. Supported: CSV, XLSX, XML, JSON.');
                return;
            }
            setError(null);
            setUploading(true);
            api.upload(file, props.contentType, props.cptSlug)
                .then(function (r) { props.onComplete(r); })
                .catch(function (e) {
                    setError(e.message || 'Upload failed');
                    setUploading(false);
                });
        }

        var typeLabel = CONTENT_TYPES.find(function (t) { return t.value === props.contentType; });
        var label = typeLabel ? typeLabel.label : props.contentType;
        if (props.cptSlug) label += ' (' + props.cptSlug + ')';

        return el('div', { className: 'simpleimport-card' },
            el('h2', null, 'Upload your ' + label.toLowerCase() + ' file'),
            error && el('div', { className: 'simpleimport-error' }, error),
            el('div', {
                className: 'simpleimport-upload-zone' + (dragging ? ' dragging' : ''),
                onDragOver: function (e) { e.preventDefault(); setDragging(true); },
                onDragLeave: function () { setDragging(false); },
                onDrop: function (e) { e.preventDefault(); setDragging(false); handleFile(e.dataTransfer.files[0]); },
                onClick: function () { inputRef.current && inputRef.current.click(); }
            },
                uploading
                    ? el('div', null, el(Spinner), el('p', null, 'Uploading and analyzing file...'))
                    : el('div', null,
                        el('p', null, el('strong', null, 'Drop your file here')),
                        el('p', null, 'or click to browse'),
                        el('p', { style: { fontSize: 11, color: '#6b7785', marginTop: 8 } }, 'Supported: CSV, XLSX, XML, JSON')
                    ),
                el('input', {
                    ref: inputRef, type: 'file', accept: '.csv,.xlsx,.xml,.json', style: { display: 'none' },
                    onChange: function (e) { handleFile(e.target.files[0]); }
                })
            ),

            el('p', { style: { marginTop: 16, display: 'flex', gap: 8 } },
                el(Button, { variant: 'tertiary', onClick: props.onBack }, '← Back'),
                el(Button, { variant: 'tertiary', onClick: props.onCancel }, 'Cancel')
            )
        );
    }

    function MappingStep(props) {
        // Start with empty mapping - users explicitly map by dragging or typing,
        // or click the Auto-Map button to populate from auto-detection.
        // Edit Draft mode: if mapping was already saved, start with that instead.
        var existingMapping = props.uploadResult.mapping || {};
        var hasExisting = Object.keys(existingMapping).length > 0;
        var mapping = useState(hasExisting ? existingMapping : {});
        var setMapping = mapping[1]; mapping = mapping[0];

        // The auto-detected mapping (used by the Auto-Map button)
        var autoMapping = props.uploadResult.auto_mapping || {};

        var saving = useState(false); var setSaving = saving[1]; saving = saving[0];
        var error = useState(null); var setError = error[1]; error = error[0];

        // The column being dragged (so drop zones know what to expect)
        var dragColumn = useState(null); var setDragColumn = dragColumn[1]; dragColumn = dragColumn[0];
        // The field currently being hovered during a drag (for highlight)
        var dragOverField = useState(null); var setDragOverField = dragOverField[1]; dragOverField = dragOverField[0];
        // Column highlighted in preview (when hovering a chip or field)
        var hoverColumn = useState(null); var setHoverColumn = hoverColumn[1]; hoverColumn = hoverColumn[0];
        // Environment info (WC version, brand plugin status, etc.)
        var env = useState(null); var setEnv = env[1]; env = env[0];
        // Caret position tracking for inserting tokens at the current cursor
        var caretInfo = useState({ target: null, start: 0, end: 0 });
        var setCaretInfo = caretInfo[1]; caretInfo = caretInfo[0];

        // Update mode + match key (lets users keep records in sync
        // with their source data, not just insert duplicates)
        var importMode = useState('update_insert');
        var setImportMode = importMode[1]; importMode = importMode[0];
        var matchKey = useState(null); // null = "auto" (use default for content type)
        var setMatchKey = matchKey[1]; matchKey = matchKey[0];

        // Batch size: rows per chunk. Defaults from env (user's last-used or 50).
        // Critical for users on shared hosting where execution timeouts hit.
        var batchSize = useState(null); // null = use env default
        var setBatchSize = batchSize[1]; batchSize = batchSize[0];

        wp.element.useEffect(function () {
            api.getEnvironment().then(setEnv).catch(function () { setEnv({}); });
        }, []);

        var headers = props.uploadResult.headers || [];
        var sample = props.uploadResult.sample || [];
        var totalRows = props.uploadResult.total_rows;
        var contentType = props.uploadResult.content_type;
        // fields list depends on env (Yoast fields only appear when WPSEO is installed).
        // env is loaded asynchronously after mount; the component re-renders when env arrives.
        var fields = getFieldsForType(contentType, env);
        var required = fields.find(function (f) { return f.required; });
        var requiredKey = required ? required.value : null;

        var columnOptions = [{ value: '', label: '— Not mapped —' }];
        headers.forEach(function (h) { columnOptions.push({ value: h, label: h }); });

        // Helper: which target field references a given column?
        // (a column can be referenced inside an expression, e.g. '[col] - [other]')
        function targetForColumn(column) {
            for (var k in mapping) {
                if (!Object.prototype.hasOwnProperty.call(mapping, k)) continue;
                var expr = mapping[k] || '';
                if (expr === column) return k; // plain reference (no brackets)
                // bracketed reference - regex to find [col]
                var pattern = new RegExp('\\[\\s*' + column.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s*\\]');
                if (pattern.test(expr)) return k;
            }
            return null;
        }

        // Helper: how many target fields are mapped?
        var mappedCount = 0;
        for (var k in mapping) {
            if (Object.prototype.hasOwnProperty.call(mapping, k) && mapping[k]) mappedCount++;
        }

        function setField(target, source) {
            var next = Object.assign({}, mapping);
            if (source === '') delete next[target]; else next[target] = source;
            setMapping(next);
        }

        /**
         * Auto-map: populate all fields with the best-guess column references.
         * Uses the server-side auto-detection result. Each mapped column becomes
         * a bracketed reference like '[product_name]' so it's consistent with
         * how users build expressions manually.
         */
        function handleAutoMap() {
            var next = Object.assign({}, mapping);
            Object.keys(autoMapping).forEach(function (target) {
                var column = autoMapping[target];
                if (column && !next[target]) {
                    next[target] = '[' + column + ']';
                }
            });
            setMapping(next);
        }

        /**
         * Clear all field mappings.
         */
        function handleClearAll() {
            setMapping({});
        }

        /**
         * Insert a column reference into a field's value at the cursor position
         * (if known), otherwise append. The reference is always wrapped in brackets
         * so it works as part of a larger expression.
         */
        function insertColumnIntoField(target, column) {
            var current = mapping[target] || '';
            var token = '[' + column + ']';
            var next;
            // If the user has a caret position recorded for this field, insert there
            if (caretInfo.target === target && typeof caretInfo.start === 'number') {
                next = current.slice(0, caretInfo.start) + token + current.slice(caretInfo.end || caretInfo.start);
            } else if (current === '') {
                next = token;
            } else {
                // No known caret - replace whole value if it's just whitespace, else append
                next = current.trim() === '' ? token : current + ' ' + token;
            }
            setField(target, next);
        }

        /**
         * Render an expression against a row - mirrors PHP ExpressionEngine.
         */
        function renderExpression(expression, row) {
            expression = (expression || '').trim();
            if (expression === '') return '';
            // No brackets - direct column lookup (handles backwards-compat draft loads)
            if (expression.indexOf('[') === -1) {
                return row[expression] !== undefined ? String(row[expression]) : '';
            }
            // Template expansion: replace each [token] with the row's column value
            var rendered = expression.replace(/\[\s*([^\[\]]+?)\s*\]/g, function (_, col) {
                return row[col] !== undefined ? String(row[col]) : '';
            });
            // Unescape literal brackets
            rendered = rendered.replace(/\\\[/g, '[').replace(/\\\]/g, ']');
            return rendered;
        }

        /**
         * Extract column names referenced in an expression.
         */
        function extractExpressionColumns(expression) {
            expression = (expression || '').trim();
            if (expression === '') return [];
            if (expression.indexOf('[') === -1) return [expression];
            var cols = [];
            var re = /\[\s*([^\[\]]+?)\s*\]/g;
            var m;
            while ((m = re.exec(expression)) !== null) {
                if (cols.indexOf(m[1]) === -1) cols.push(m[1]);
            }
            return cols;
        }

        // ---- DRAG HANDLERS ----
        function handleDragStart(column, e) {
            // Make sure the drag has a payload (Firefox requires this)
            if (e.dataTransfer) {
                e.dataTransfer.setData('text/plain', column);
                e.dataTransfer.effectAllowed = 'copy';
            }
            setDragColumn(column);
        }
        function handleDragEnd() {
            setDragColumn(null);
            setDragOverField(null);
        }
        function handleDragOver(fieldValue, e) {
            // Required to allow drop
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'copy';
            if (dragOverField !== fieldValue) setDragOverField(fieldValue);
        }
        function handleDragLeave(fieldValue) {
            if (dragOverField === fieldValue) setDragOverField(null);
        }
        function handleDrop(fieldValue, e) {
            e.preventDefault();
            var column = dragColumn || (e.dataTransfer && e.dataTransfer.getData('text/plain'));
            // Detect a pill move (vs. dropping a fresh chip from the column strip)
            // by looking for any pill on the page currently tagged data-pill-dragging.
            var draggedPill = document.querySelector('.simpleimport-token[data-pill-dragging="1"]');
            if (column) {
                // Find the TokenInput's contenteditable div within the drop target row.
                var row = e.currentTarget;
                var editable = row.querySelector('.simpleimport-token-input');

                // If this is a pill move, remove the source pill FIRST so we don't
                // end up with a duplicate. The insertion below will place the
                // moved pill at the new cursor position.
                // Important: the drop event has already updated the selection to
                // the drop point (most browsers), so we can rely on selectionchange.
                if (draggedPill && draggedPill.parentNode) {
                    draggedPill.parentNode.removeChild(draggedPill);
                }

                if (editable && typeof editable._insertToken === 'function') {
                    editable._insertToken(column);
                } else {
                    insertColumnIntoField(fieldValue, column);
                }
            }
            setDragColumn(null);
            setDragOverField(null);
        }

        function handleStart() {
            setError(null);
            setSaving(true);
            // Resolve the actual match key: if user picked one, use it; otherwise
            // pick the first available for this content type as the default.
            var typeKeys = (env && env.match_keys && env.match_keys[contentType]) || [];
            var resolvedMatchKey = matchKey || typeKeys[0] || 'sku';
            // Resolve batch size: user picked one, or fall back to env default
            var resolvedBatchSize = batchSize || (env && env.batch_size && env.batch_size.default) || 50;

            // Normal "Start import" path
            api.updateMapping(props.importId, mapping, importMode, resolvedMatchKey, resolvedBatchSize)
                .then(function () { return api.startImport(props.importId); })
                .then(function () { props.onStart(); })
                .catch(function (e) { setError(e.message || 'Could not start'); setSaving(false); });
        }

        var canStart = requiredKey ? !!mapping[requiredKey] : true;
        var firstRow = sample[0] || {};

        var varConfig = props.uploadResult.variation_config || null;
        var hasVariations = varConfig && varConfig.mode === 'parent_sku';
        var attrCount = varConfig && varConfig.attribute_columns ? Object.keys(varConfig.attribute_columns).length : 0;

        // Render a strip of column chips. The same component is rendered
        // at the top of the page AND inside the right sidebar so chips are
        // always reachable while scrolling through a long field list.
        function renderChipStrip(extraClassName) {
            return el('div', { className: 'simpleimport-columns-chips' + (extraClassName ? ' ' + extraClassName : '') },
                headers.map(function (h) {
                    var usedFor = targetForColumn(h);
                    var isUsed = !!usedFor;
                    var sampleVal = firstRow[h] || '';
                    var className = 'simpleimport-chip' + (isUsed ? ' is-used' : '') + (dragColumn === h ? ' is-dragging' : '') + (hoverColumn === h ? ' is-hover' : '');
                    return el('div', {
                        key: h,
                        className: className,
                        draggable: true,
                        onDragStart: function (e) { handleDragStart(h, e); },
                        onDragEnd: handleDragEnd,
                        onMouseEnter: function () { setHoverColumn(h); },
                        onMouseLeave: function () { setHoverColumn(null); },
                        title: isUsed ? 'Mapped to: ' + (fields.find(function (f) { return f.value === usedFor; }) || {}).label : (sampleVal ? 'Sample: ' + sampleVal : h)
                    },
                        el('span', { className: 'simpleimport-chip-name' }, h),
                        isUsed && el('span', { className: 'simpleimport-chip-check' }, '✓')
                    );
                })
            );
        }

        // ---- RENDER ----
        return el('div', { className: 'simpleimport-card' },
            el('div', { className: 'simpleimport-mapping-header' },
                el('h2', { style: { margin: 0 } }, 'Map your columns'),
                el('div', { className: 'simpleimport-mapping-summary' },
                    el('span', null, el('strong', null, totalRows), ' rows ready'),
                    el('span', null, ' • '),
                    el('span', null, el('strong', null, mappedCount), ' of ', fields.length, ' fields mapped')
                )
            ),
            error && el(Notice, { status: 'error', isDismissible: false }, error),

            // === COLUMN STRIP (drag source) ===
            el('div', { className: 'simpleimport-columns-strip' },
                el('div', { className: 'simpleimport-columns-strip-header' },
                    el('span', { className: 'simpleimport-section-label' }, 'Your file columns'),
                    el('span', { className: 'simpleimport-columns-hint' },
                        'Drag onto a field below'
                    )
                ),
                renderChipStrip()
            ),

            // === BODY SPLIT: fields on the left, preview sidebar on the right ===
            // Section labels live above the split so both columns start at the same Y.
            el('div', { className: 'simpleimport-mapping-body-labels' },
                el('div', { className: 'simpleimport-mapping-body-labels-left' },
                    el('span', { className: 'simpleimport-section-label' }, 'Map to ' + (contentType || 'product') + ' fields'),
                    el('div', { className: 'simpleimport-mapping-actions-inline' },
                        el(Button, {
                            variant: 'secondary',
                            onClick: handleAutoMap,
                            size: 'small',
                            title: 'Fill in best-guess column mappings for fields that aren\'t already set'
                        }, '✨ Auto-Map'),
                        mappedCount > 0 && el(Button, {
                            variant: 'tertiary',
                            onClick: handleClearAll,
                            size: 'small',
                            isDestructive: true,
                            title: 'Remove all current field mappings'
                        }, 'Clear all')
                    )
                ),
                el('span', { className: 'simpleimport-section-label simpleimport-section-label-right' }, 'Data preview')
            ),
            el('div', { className: 'simpleimport-mapping-body' },

                // Left: fields list
                el('div', { className: 'simpleimport-mapping-main' },
                    el('div', { className: 'simpleimport-fields-list' },
                        // Group fields by their `group` property. Fields without a group
                        // belong to the base section (no header). Each named group gets a
                        // small section header rendered before its first field.
                        (function () {
                            var output = [];
                            var lastGroup = null;
                            fields.forEach(function (field, fieldIdx) {
                                var groupKey = field.group || null;
                                if (groupKey !== lastGroup && groupKey !== null) {
                                    // Render a section header
                                    var groupMeta = GROUP_META[groupKey] || { label: groupKey, icon: '' };
                                    output.push(el('div', {
                                        key: 'group-' + groupKey,
                                        className: 'simpleimport-field-group-header'
                                    },
                                        groupMeta.icon && el('span', { className: 'simpleimport-field-group-icon' }, groupMeta.icon),
                                        el('span', { className: 'simpleimport-field-group-label' }, groupMeta.label),
                                        groupMeta.subtitle && el('span', { className: 'simpleimport-field-group-subtitle' }, groupMeta.subtitle)
                                    ));
                                }
                                lastGroup = groupKey;

                                var expression = mapping[field.value] || '';

                                // Smart preview: try row 1 first. If empty, scan through
                                // subsequent sample rows for a non-empty rendering. Returns
                                // { value, rowIndex } so we can tell the user "this came from row N".
                                // Common case where this matters: variable-product CSVs where
                                // row 1 is the parent (no price/stock) and rows 2+ are variations
                                // (no name/description). Showing "(empty)" on either is misleading.
                                var sampleValue = '';
                                var sampleRowIndex = 0; // 0 = row 1 (default), -1 = none found
                                if (expression) {
                                    sampleValue = renderExpression(expression, firstRow);
                                    if (sampleValue === '' || sampleValue == null) {
                                        // Scan rows 2..N for the first non-empty value
                                        for (var srIdx = 1; srIdx < sample.length; srIdx++) {
                                            var alt = renderExpression(expression, sample[srIdx] || {});
                                            if (alt !== '' && alt != null) {
                                                sampleValue = alt;
                                                sampleRowIndex = srIdx;
                                                break;
                                            }
                                        }
                                        if (sampleValue === '' || sampleValue == null) {
                                            sampleRowIndex = -1; // truly empty across all sample rows
                                        }
                                    }
                                }

                                var isReq = !!field.required;
                                var isMapped = !!expression;
                                var isMissing = isReq && !isMapped;
                                var isOver = dragOverField === field.value;
                                var refCols = extractExpressionColumns(expression);

                                var rowClass = 'simpleimport-field-row';
                                if (isMapped) rowClass += ' is-mapped';
                                if (isMissing) rowClass += ' is-missing';
                                if (isOver) rowClass += ' is-drag-over';
                                if (groupKey) rowClass += ' is-grouped';

                                output.push(el('div', {
                                    key: field.value,
                                    className: rowClass,
                                    onDragOver: function (e) { handleDragOver(field.value, e); },
                                    onDragLeave: function () { handleDragLeave(field.value); },
                                    onDrop: function (e) { handleDrop(field.value, e); },
                                    onMouseEnter: function () {
                                        if (refCols.length > 0) setHoverColumn(refCols[0]);
                                    },
                                    onMouseLeave: function () { setHoverColumn(null); }
                                },
                                    el('div', { className: 'simpleimport-field-label' },
                                        el('span', null, field.label),
                                        isReq && el('span', { className: 'simpleimport-field-required' }, 'required'),
                                        field.hint && el('span', {
                                            className: 'simpleimport-field-hint-info',
                                            title: field.hint
                                        }, 'ⓘ'),
                                        field.value === 'brands' && env && el('span', {
                                            className: 'simpleimport-field-hint' + (env.brands && env.brands.supported ? ' is-supported' : ' is-fallback'),
                                            title: env.brands && env.brands.supported
                                                ? 'Brand terms will be added to: ' + env.brands.provider
                                                : (env.brands && env.brands.fallback_message) || ''
                                        },
                                            env.brands && env.brands.supported
                                                ? '✓ ' + (env.brands.provider || 'brand plugin')
                                                : '⚠ fallback: local attribute'
                                        )
                                    ),
                                    el('div', { className: 'simpleimport-field-control' },
                                        el(TokenInput, {
                                            value: expression,
                                            placeholder: isOver ? 'Drop column here' : 'Drag a column or type literal text',
                                            isDragOver: isOver,
                                            onFocus: function () {
                                                setCaretInfo({ target: field.value, start: 0, end: 0 });
                                            },
                                            onChange: function (v) { setField(field.value, v); }
                                        })
                                    ),
                                    el('div', { className: 'simpleimport-field-preview' },
                                        isMapped
                                            ? [
                                                el('span', {
                                                    key: 'val',
                                                    className: 'simpleimport-field-preview-value' +
                                                        (sampleRowIndex > 0 ? ' is-from-later-row' : ''),
                                                    // Render HTML inline using dangerouslySetInnerHTML so tags like
                                                    // <b>, <br>, <em>, <a> show their effect. Input is sanitized
                                                    // via stripDangerousHtml before reaching here.
                                                    dangerouslySetInnerHTML: sampleValue !== ''
                                                        ? { __html: stripDangerousHtml(sampleValue) }
                                                        : undefined,
                                                    title: sampleRowIndex > 0
                                                        ? 'Row 1 is empty for this field; showing first non-empty value (row ' + (sampleRowIndex + 1) + ')'
                                                        : (sampleRowIndex < 0 ? 'Empty in all sample rows - check your mapping' : undefined)
                                                },
                                                    sampleValue === '' ? el('em', { style: { color: '#9ca3af' } },
                                                        sampleRowIndex < 0 ? '(empty in sample)' : '(empty)') : null
                                                ),
                                                // Small row-number badge when the preview is from a non-first row.
                                                // Tells the user "this field IS mapped, the value just lives in another row".
                                                // Common with variable products: parent fields in row 1, variation fields in row 2+.
                                                sampleValue !== '' && sampleRowIndex > 0 && el('span', {
                                                    key: 'rowbadge',
                                                    className: 'simpleimport-field-preview-row-badge',
                                                    title: 'Row 1 is empty for this field — showing row ' + (sampleRowIndex + 1) + ' instead'
                                                }, 'r' + (sampleRowIndex + 1)),
                                                sampleValue !== '' && el('span', { key: 'tip', className: 'simpleimport-field-preview-tooltip' },
                                                    el('span', { className: 'simpleimport-field-preview-tooltip-label' },
                                                        sampleRowIndex > 0
                                                            ? 'How this will look (row ' + (sampleRowIndex + 1) + ' — row 1 empty)'
                                                            : 'How this will look (row 1)'),
                                                    el('div', {
                                                        className: 'simpleimport-field-preview-tooltip-rendered',
                                                        dangerouslySetInnerHTML: { __html: stripDangerousHtml(sampleValue) }
                                                    }),
                                                    // Also show the raw expression so users can see their template
                                                    el('span', { className: 'simpleimport-field-preview-tooltip-label', style: { marginTop: 8 } }, 'Template'),
                                                    el('div', { className: 'simpleimport-field-preview-tooltip-raw' }, expression)
                                                )
                                            ]
                                            : el('span', { className: 'simpleimport-field-preview-empty' },
                                                isOver ? 'Drop column here' : '—')
                                    ),
                                    isMapped && el('button', {
                                        type: 'button',
                                        className: 'simpleimport-field-clear',
                                        onClick: function () { setField(field.value, ''); },
                                        title: 'Clear mapping',
                                        'aria-label': 'Clear mapping for ' + field.label
                                    }, '×')
                                ));
                            });
                            return output;
                        })()
                    )
                ),

                // Right column: sticky stack of preview sidebar + variation tree
                el('div', { className: 'simpleimport-mapping-right' },
                    // Sticky chip mini-strip in the sidebar - shows the same column
                    // chips as the top strip, so when users scroll deep into the
                    // field list they can still drag-drop from here without scrolling
                    // back up. The whole right column is sticky so this stays visible.
                    el('div', { className: 'simpleimport-sidebar-chips' },
                        el('div', { className: 'simpleimport-sidebar-chips-header' },
                            el('span', null, 'Columns'),
                            el('span', { className: 'simpleimport-sidebar-chips-count' }, headers.length)
                        ),
                        renderChipStrip('simpleimport-columns-chips-compact')
                    ),
                    el(PreviewSidebar, {
                        headers: headers,
                        rows: sample,
                        hoverColumn: hoverColumn,
                        onColumnHover: setHoverColumn,
                        mappedColumns: getMappedColumns(mapping)
                    }),
                    hasVariations && el(VariationTreePanel, {
                        rows: sample,
                        mapping: mapping,
                        variationConfig: varConfig,
                        contentType: contentType
                    }),
                    el(ProductPreviewCard, {
                        headers: headers,
                        rows: sample,
                        mapping: mapping,
                        contentType: contentType
                    })
                )
            ),

            // === IMPORT MODE PANEL ===
            // Sync mode chooser. Smart defaults: update_insert + first match key
            // for the content type. Users can change either before starting.
            el('div', { className: 'simpleimport-mode-panel' },
                el('div', { className: 'simpleimport-mode-panel-header' },
                    el('span', { className: 'simpleimport-mode-panel-title' }, 'When the same record already exists'),
                    el('span', { className: 'simpleimport-mode-panel-hint' },
                        'How should the importer handle rows that match existing items?'
                    )
                ),
                el('div', { className: 'simpleimport-mode-panel-controls' },
                    el('div', { className: 'simpleimport-mode-options' },
                        ((env && env.import_modes) || [
                            { value: 'update_insert', label: 'Update existing, insert new (sync)' },
                            { value: 'insert',        label: 'Insert new only' },
                            { value: 'update_skip',   label: 'Update existing only' },
                        ]).map(function (m) {
                            return el('label', {
                                key: m.value,
                                className: 'simpleimport-mode-option' + (importMode === m.value ? ' is-selected' : '')
                            },
                                el('input', {
                                    type: 'radio',
                                    name: 'import_mode',
                                    value: m.value,
                                    checked: importMode === m.value,
                                    onChange: function () { setImportMode(m.value); }
                                }),
                                el('span', { className: 'simpleimport-mode-option-label' }, m.label),
                                m.description && el('span', { className: 'simpleimport-mode-option-desc' }, m.description)
                            );
                        })
                    ),
                    el('div', { className: 'simpleimport-match-key' },
                        el('label', { className: 'simpleimport-match-key-label' }, 'Match records by'),
                        el('select', {
                            className: 'simpleimport-match-key-select',
                            value: matchKey || ((env && env.match_keys && env.match_keys[contentType] && env.match_keys[contentType][0]) || 'sku'),
                            onChange: function (e) { setMatchKey(e.target.value); }
                        },
                            ((env && env.match_keys && env.match_keys[contentType]) || ['sku', 'slug', 'title', 'id']).map(function (k) {
                                return el('option', { key: k, value: k }, k.toUpperCase());
                            })
                        )
                    )
                ),
                // Advanced row: batch size. Most users never need this; small text
                // shows the file size impact (e.g. "1,247 rows ~ 25 batches"). Users
                // on shared hosting with timeouts can dial this down.
                el('div', { className: 'simpleimport-batch-row' },
                    el('label', { className: 'simpleimport-batch-label' },
                        'Rows per batch',
                        el('span', { className: 'simpleimport-batch-hint' },
                            ' — lower if your host hits timeouts')
                    ),
                    el('div', { className: 'simpleimport-batch-controls' },
                        ((env && env.batch_size && env.batch_size.presets) || []).map(function (preset) {
                            var resolvedSize = batchSize || (env && env.batch_size && env.batch_size.default) || 50;
                            return el('button', {
                                key: preset.value,
                                type: 'button',
                                className: 'simpleimport-batch-preset' + (resolvedSize === preset.value ? ' is-selected' : ''),
                                title: preset.description,
                                onClick: function () { setBatchSize(preset.value); }
                            },
                                el('span', { className: 'simpleimport-batch-preset-label' }, preset.label),
                                el('span', { className: 'simpleimport-batch-preset-value' }, preset.value)
                            );
                        }),
                        el('div', { className: 'simpleimport-batch-custom' },
                            el('label', { className: 'simpleimport-batch-custom-label' }, 'Custom'),
                            el('input', {
                                type: 'number',
                                className: 'simpleimport-batch-custom-input',
                                min: (env && env.batch_size && env.batch_size.min) || 1,
                                max: (env && env.batch_size && env.batch_size.max) || 1000,
                                value: batchSize || (env && env.batch_size && env.batch_size.default) || 50,
                                onChange: function (e) {
                                    var n = parseInt(e.target.value, 10);
                                    if (!isNaN(n) && n > 0) setBatchSize(n);
                                }
                            })
                        ),
                        // Show count of batches for current size
                        (function () {
                            var resolvedSize = batchSize || (env && env.batch_size && env.batch_size.default) || 50;
                            var totalRows = parseInt(props.uploadResult.total_rows || 0, 10);
                            if (totalRows === 0) return null;
                            var n = Math.ceil(totalRows / resolvedSize);
                            return el('span', { className: 'simpleimport-batch-hint-strong' },
                                totalRows.toLocaleString() + ' rows ≈ ' + n + ' batch' + (n === 1 ? '' : 'es')
                            );
                        })()
                    )
                )
            ),

            // === ACTIONS ===
            el('div', { className: 'simpleimport-mapping-actions' },
                el(Button, {
                    variant: 'primary', onClick: handleStart,
                    isBusy: saving, disabled: !canStart || saving
                }, saving ? 'Starting...' : 'Start Import'),
                el(Button, { variant: 'tertiary', onClick: props.onCancel, disabled: saving }, 'Cancel'),
                canStart
                    ? el('span', { className: 'simpleimport-ready-indicator' }, '✓ Ready to import')
                    : el('span', { className: 'simpleimport-not-ready-indicator' },
                        'Map "' + (required ? required.label.replace(' *', '') : '') + '" to continue')
            )
        );
    }

    /**
     * TokenInput: contenteditable input that renders [col] references as
     * atomic pill tokens. User can type freely between pills, and pills can
     * only be removed as a whole (clicking the × on a pill, or backspacing
     * directly over it). Drops from the chip strip insert a pill at the cursor.
     *
     * Value model:
     *   External value (in mapping state): string with [bracketed] tokens.
     *     e.g. "[brand] - [name]" or "Sale: [name]!"
     *   Internal DOM: <div contenteditable>
     *     <span class="token" data-col="brand">brand×</span>
     *     " - "
     *     <span class="token" data-col="name">name×</span>
     *   </div>
     *   On every input/blur, we walk children and re-serialize to the bracketed
     *   form, then call onChange with the new string.
     *
     * Props:
     *   value:           current expression string
     *   onChange(string): called when the value changes
     *   onFocus():       optional - notify parent the input has focus
     *   placeholder:     shown when empty
     *   className:       extra class on root
     *   onDrop(col):     called when a chip is dropped on this input
     *   isDragOver:      bool - render a drop-target highlight when true
     */
    function TokenInput(props) {
        var ref = wp.element.useRef(null);
        var lastSerialized = wp.element.useRef(props.value || '');

        // Parse an expression string into an array of { type: 'token'|'text', value: string }
        function parse(str) {
            str = str || '';
            var out = [];
            // Match [col] tokens; everything else is plain text
            var re = /\[\s*([^\[\]]+?)\s*\]/g;
            var lastEnd = 0;
            var m;
            while ((m = re.exec(str)) !== null) {
                if (m.index > lastEnd) {
                    out.push({ type: 'text', value: str.slice(lastEnd, m.index) });
                }
                out.push({ type: 'token', value: m[1] });
                lastEnd = m.index + m[0].length;
            }
            if (lastEnd < str.length) {
                out.push({ type: 'text', value: str.slice(lastEnd) });
            }
            return out;
        }

        // Walk DOM children and serialize back to string form.
        // Always normalizes so each pill has a single space on each side
        // (unless at the very start/end of the value). This invariant makes
        // sure pills look "atomic" in the UI - text never appears flush
        // against a pill edge, whether the user typed it that way or pasted.
        function serialize(node) {
            if (!node) return '';
            var out = '';
            for (var i = 0; i < node.childNodes.length; i++) {
                var child = node.childNodes[i];
                if (child.nodeType === 3) { // text
                    // Strip zero-width spaces (used as cursor landing zones around pills)
                    out += child.nodeValue.replace(/\u200B/g, '');
                } else if (child.nodeType === 1) {
                    if (child.classList && child.classList.contains('simpleimport-token')) {
                        var col = child.getAttribute('data-col') || '';
                        if (col) out += '[' + col + ']';
                    } else if (child.tagName === 'BR') {
                        // ignore line breaks - we're single-line
                    } else {
                        // Some other element (paste artifact, etc.) - take its text
                        out += (child.textContent || '').replace(/\u200B/g, '');
                    }
                }
            }
            return normalizePillSpacing(out);
        }

        /**
         * Normalize the expression so every pill is separated from adjacent
         * text by a single space. Examples:
         *   "text[col]more"   -> "text [col] more"
         *   "[a][b]"          -> "[a] [b]"
         *   "[col]"           -> "[col]"        (no padding at start/end of value)
         *   "  [col]  "       -> "[col]"        (collapse leading/trailing whitespace)
         *   "text [col] more" -> "text [col] more"   (already correct - unchanged)
         */
        function normalizePillSpacing(str) {
            if (!str) return str;
            // Add a space before any [col] that's preceded by a non-space
            str = str.replace(/([^\s])(\[[^\[\]]+\])/g, '$1 $2');
            // Add a space after any [col] that's followed by a non-space
            str = str.replace(/(\[[^\[\]]+\])([^\s])/g, '$1 $2');
            // Collapse multiple consecutive spaces between pills to a single one
            str = str.replace(/(\])\s{2,}(\[)/g, '$1 $2');
            // Trim leading / trailing whitespace at the value boundaries
            // (pills sitting at the very start/end shouldn't have padding outside)
            str = str.replace(/^\s+/, '').replace(/\s+$/, '');
            return str;
        }

        // Build the DOM from a string (used when external value changes).
        // After normalizePillSpacing() runs, the input string always has at
        // least one space on each side of every pill. We translate those
        // spaces into REAL text nodes (not zero-width) so the cursor has a
        // visible landing spot. Result: cursor never appears to touch a pill.
        function buildDom(node, str) {
            if (!node) return;
            while (node.firstChild) node.removeChild(node.firstChild);
            // Apply space-normalization to whatever was passed in - safeguards
            // against external value updates that didn't go through serialize().
            str = normalizePillSpacing(str || '');
            var parts = parse(str);

            parts.forEach(function (p) {
                if (p.type === 'text') {
                    node.appendChild(document.createTextNode(p.value));
                } else {
                    node.appendChild(makeTokenSpan(p.value));
                }
            });

            // Ensure there's always at least one text node at the very start
            // and end so the caret can land at either boundary. If the input
            // starts/ends with a pill, prepend/append a zero-width pad as
            // a fallback landing zone (these get stripped on serialize).
            if (!node.firstChild || (node.firstChild.nodeType === 1 && node.firstChild.classList.contains('simpleimport-token'))) {
                node.insertBefore(document.createTextNode('\u200B'), node.firstChild);
            }
            if (node.lastChild && node.lastChild.nodeType === 1 && node.lastChild.classList.contains('simpleimport-token')) {
                node.appendChild(document.createTextNode('\u200B'));
            }
        }

        function makeTokenSpan(col) {
            var span = document.createElement('span');
            span.className = 'simpleimport-token';
            span.setAttribute('contenteditable', 'false');
            span.setAttribute('data-col', col);
            // Pills are draggable - drag a pill to another position within
            // the same field or to a different field. On drop, the source pill
            // is removed and a new pill inserted at the cursor.
            span.setAttribute('draggable', 'true');
            var label = document.createElement('span');
            label.className = 'simpleimport-token-label';
            label.textContent = col;
            var x = document.createElement('span');
            x.className = 'simpleimport-token-x';
            x.textContent = '×';
            x.setAttribute('contenteditable', 'false');
            x.addEventListener('mousedown', function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (span.parentNode) span.parentNode.removeChild(span);
                handleChange();
            });
            // Drag-out handler: when this pill starts being dragged, mark it
            // as the "source" so on successful drop we can remove it from here.
            span.addEventListener('dragstart', function (e) {
                e.dataTransfer.setData('text/plain', col);
                // Custom marker - tells drop handlers this is a pill move,
                // not a new chip from the column strip
                e.dataTransfer.setData('application/x-simpleimport-pill-move', col);
                e.dataTransfer.effectAllowed = 'move';
                // Tag the pill element so the drop handler can find and remove it.
                // Using a temporary data-attribute keeps state out of React.
                span.setAttribute('data-pill-dragging', '1');
                // Small fade to show it's being moved
                setTimeout(function () { span.classList.add('is-dragging'); }, 0);
            });
            span.addEventListener('dragend', function () {
                span.removeAttribute('data-pill-dragging');
                span.classList.remove('is-dragging');
            });
            span.appendChild(label);
            span.appendChild(x);
            return span;
        }

        function handleChange() {
            if (!ref.current) return;
            var serialized = serialize(ref.current);
            if (serialized !== lastSerialized.current) {
                lastSerialized.current = serialized;
                if (props.onChange) props.onChange(serialized);
            }
        }

        // Sync external value -> DOM (only when value differs from what we have)
        wp.element.useEffect(function () {
            if (!ref.current) return;
            var current = serialize(ref.current);
            if ((props.value || '') !== current) {
                buildDom(ref.current, props.value || '');
                lastSerialized.current = props.value || '';
            }
        }, [props.value]);

        // Insert a token pill at the current caret position. Falls back to
        // appending if no selection is inside the input. Always pads the pill
        // with zero-width text nodes so the user can place the cursor before
        // and after it.
        function insertTokenAtCaret(col) {
            if (!ref.current) return;
            ref.current.focus();
            var span = makeTokenSpan(col);
            // Use real space characters as pads. This makes the spacing
            // around the pill visible immediately (not just on blur after
            // normalization), AND gives the cursor a real text node to live in.
            // Serialize() trims leading/trailing whitespace, so a pill at the
            // start/end of the value won't have an awkward space outside.
            var leadingPad = document.createTextNode(' ');
            var trailingPad = document.createTextNode(' ');
            var sel = window.getSelection();
            var inserted = false;
            if (sel && sel.rangeCount > 0) {
                var range = sel.getRangeAt(0);
                if (ref.current.contains(range.startContainer)) {
                    range.deleteContents();
                    // Insert leading-space → pill → trailing-space as a unit
                    range.insertNode(trailingPad);
                    trailingPad.parentNode.insertBefore(span, trailingPad);
                    span.parentNode.insertBefore(leadingPad, span);
                    // Move caret to after the trailing space so user keeps typing
                    range.setStartAfter(trailingPad);
                    range.setEndAfter(trailingPad);
                    sel.removeAllRanges();
                    sel.addRange(range);
                    inserted = true;
                }
            }
            if (!inserted) {
                // Empty editor or no caret - append. Don't add leading space
                // since there's nothing before the pill (would create awkward
                // visual indent).
                ref.current.appendChild(span);
                ref.current.appendChild(trailingPad);
            }
            handleChange();
        }

        /**
         * Find the pill element immediately before the current caret position,
         * if the caret is right at the start of its containing text/pill.
         * Returns null if there's no pill to delete.
         */
        function findPillBeforeCaret() {
            var sel = window.getSelection();
            if (!sel || sel.rangeCount === 0) return null;
            var range = sel.getRangeAt(0);
            if (!ref.current.contains(range.startContainer)) return null;
            if (!range.collapsed) return null; // there's a selection; default behavior

            var node = range.startContainer;
            var offset = range.startOffset;

            // Case A: caret in a text node. If the text up to caret is empty or
            // just zero-width chars, look at previous sibling.
            if (node.nodeType === 3) {
                var before = node.nodeValue.substring(0, offset).replace(/\u200B/g, '');
                if (before === '') {
                    var prev = node.previousSibling;
                    if (prev && prev.classList && prev.classList.contains('simpleimport-token')) {
                        return prev;
                    }
                }
            }
            // Case B: caret in the root element at some child index -> look at the
            // child immediately before that index
            if (node === ref.current && offset > 0) {
                var candidate = node.childNodes[offset - 1];
                if (candidate && candidate.classList && candidate.classList.contains('simpleimport-token')) {
                    return candidate;
                }
                // Maybe the previous child is a zero-width text node and the one before is a pill
                if (candidate && candidate.nodeType === 3 && (candidate.nodeValue || '').replace(/\u200B/g, '') === '') {
                    var prev2 = candidate.previousSibling;
                    if (prev2 && prev2.classList && prev2.classList.contains('simpleimport-token')) {
                        return prev2;
                    }
                }
            }
            return null;
        }

        /**
         * Rebuild the DOM from the current text content, converting any typed
         * [col] patterns into pill spans. Called on blur. Preserves cursor by
         * not re-running if focus is still inside.
         */
        function reparseOnBlur() {
            if (!ref.current) return;
            // Serialize current state (text nodes get pulled out as-is, including
            // any literal [foo] the user typed)
            var serialized = serialize(ref.current);
            // Rebuild from the serialized form - this re-parses and turns any
            // typed [foo] into a pill
            buildDom(ref.current, serialized);
            // Run change handler in case re-parsing differs from current value
            handleChange();
        }

        // Expose insertToken to parent via the ref (slightly hacky but works)
        wp.element.useEffect(function () {
            if (ref.current) ref.current._insertToken = insertTokenAtCaret;
        });

        var hasContent = (props.value || '').length > 0;

        return el('div', { className: 'simpleimport-token-input-wrap' + (props.isDragOver ? ' is-drag-over' : '') + (props.className ? ' ' + props.className : '') },
            el('div', {
                ref: ref,
                className: 'simpleimport-token-input' + (hasContent ? ' has-content' : ''),
                contentEditable: true,
                suppressContentEditableWarning: true,
                spellCheck: false,
                onInput: handleChange,
                onBlur: reparseOnBlur,
                onFocus: props.onFocus,
                // While a chip or pill is being dragged over the input, move the
                // browser caret to follow the mouse pointer. This makes the natural
                // text-input cursor act as a live drop indicator showing precisely
                // where the new pill will land - users can see and aim before releasing.
                onDragOver: function (e) {
                    e.preventDefault();
                    if (e.dataTransfer) e.dataTransfer.dropEffect = 'copy';
                    if (!ref.current) return;
                    // Get the caret position closest to the mouse pointer
                    var range = null;
                    if (document.caretRangeFromPoint) {
                        // Chrome/Safari
                        range = document.caretRangeFromPoint(e.clientX, e.clientY);
                    } else if (document.caretPositionFromPoint) {
                        // Firefox
                        var pos = document.caretPositionFromPoint(e.clientX, e.clientY);
                        if (pos) {
                            range = document.createRange();
                            range.setStart(pos.offsetNode, pos.offset);
                            range.collapse(true);
                        }
                    }
                    if (range && ref.current.contains(range.startContainer)) {
                        var sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(range);
                        // Also focus the input so the caret is visible
                        if (document.activeElement !== ref.current) {
                            ref.current.focus({ preventScroll: true });
                        }
                        ref.current.classList.add('is-drag-target');
                    }
                },
                onDragLeave: function () {
                    if (ref.current) ref.current.classList.remove('is-drag-target');
                },
                // The actual drop is handled by the parent field-row's handleDrop,
                // but clear the visual state here as well.
                onDrop: function () {
                    if (ref.current) ref.current.classList.remove('is-drag-target');
                },
                onPaste: function (e) {
                    // Force plain-text paste so users can't accidentally paste rich HTML
                    e.preventDefault();
                    var text = (e.clipboardData || window.clipboardData).getData('text');
                    if (text) {
                        document.execCommand('insertText', false, text);
                    }
                },
                onKeyDown: function (e) {
                    // Single-line: prevent Enter from creating a <br>
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        // Treat Enter as commit -> trigger pill re-parse, then blur
                        reparseOnBlur();
                        if (ref.current) ref.current.blur();
                        return;
                    }
                    // Backspace: if caret is directly after a pill, remove the pill
                    // in one keystroke (most intuitive for users)
                    if (e.key === 'Backspace') {
                        var pill = findPillBeforeCaret();
                        if (pill) {
                            e.preventDefault();
                            if (pill.parentNode) pill.parentNode.removeChild(pill);
                            handleChange();
                            return;
                        }
                    }
                }
            }),
            !hasContent && el('span', { className: 'simpleimport-token-input-placeholder' },
                props.placeholder || 'Drag a column here, or type text mixing literal text with column pills'
            )
        );
    }

    /**
     * Helper: get the set of columns currently referenced by any field's expression.
     * Handles both plain references ('col') and bracketed ones ('[col]', '[a] [b]').
     */
    function getMappedColumns(mapping) {
        var out = {};
        for (var k in mapping) {
            if (!Object.prototype.hasOwnProperty.call(mapping, k)) continue;
            var expr = mapping[k] || '';
            if (!expr) continue;
            if (expr.indexOf('[') === -1) {
                // Plain column reference
                out[expr] = true;
            } else {
                // Extract bracketed columns
                var re = /\[\s*([^\[\]]+?)\s*\]/g;
                var m;
                while ((m = re.exec(expr)) !== null) {
                    out[m[1]] = true;
                }
            }
        }
        return out;
    }

    /**
     * Sticky data preview sidebar.
     * Shows a compact table of the sample rows. Highlights the hovered column.
     * Marks mapped columns with a checkmark in the header.
     */
    /**
     * Inline-editable name field used in the imports list. Renders as plain
     * text by default; clicking turns it into a text input. Enter saves;
     * Esc cancels; blur saves.
     */
    function EditableName(props) {
        var editing = useState(false);
        var setEditing = editing[1]; editing = editing[0];
        var draft = useState(props.value || '');
        var setDraft = draft[1]; draft = draft[0];
        var saving = useState(false);
        var setSaving = saving[1]; saving = saving[0];

        // Keep draft in sync with external value when not editing
        wp.element.useEffect(function () {
            if (!editing) setDraft(props.value || '');
        }, [props.value, editing]);

        function commit() {
            if (saving) return;
            var trimmed = (draft || '').trim();
            // Empty string clears the custom name back to the system label.
            if (trimmed === (props.value || '').trim()) {
                setEditing(false);
                return;
            }
            setSaving(true);
            Promise.resolve(props.onSave(trimmed))
                .then(function () {
                    setEditing(false);
                    setSaving(false);
                })
                .catch(function () {
                    setSaving(false);
                });
        }
        function cancel() {
            setDraft(props.value || '');
            setEditing(false);
        }

        if (editing) {
            return el('input', {
                type: 'text',
                className: 'simpleimport-editable-name-input',
                value: draft,
                autoFocus: true,
                placeholder: props.placeholder || 'Enter a name',
                disabled: saving,
                onChange: function (e) { setDraft(e.target.value); },
                onBlur: commit,
                onKeyDown: function (e) {
                    if (e.key === 'Enter') { e.preventDefault(); commit(); }
                    else if (e.key === 'Escape') { e.preventDefault(); cancel(); }
                }
            });
        }
        return el('span', {
            className: 'simpleimport-editable-name' + (props.value ? '' : ' is-placeholder'),
            onClick: function () { setEditing(true); },
            title: 'Click to rename'
        },
            props.value || props.placeholder || 'Click to name',
            el('span', { className: 'simpleimport-editable-name-pencil' }, '✎')
        );
    }

    function PreviewSidebar(props) {
        var headers = props.headers || [];
        var rows = props.rows || [];

        if (headers.length === 0) {
            return el('aside', { className: 'simpleimport-preview-sidebar' },
                el('div', { className: 'simpleimport-preview-empty' }, 'No data to preview.')
            );
        }

        return el('aside', { className: 'simpleimport-preview-sidebar' },
            el('div', { className: 'simpleimport-preview-header' },
                el('span', { className: 'simpleimport-preview-meta' },
                    'First ', rows.length, ' rows of your file'
                )
            ),
            el('div', { className: 'simpleimport-preview-scroll' },
                el('table', { className: 'simpleimport-preview-table' },
                    el('thead', null,
                        el('tr', null,
                            el('th', { className: 'simpleimport-preview-th-row' }, '#'),
                            headers.map(function (h) {
                                var isMapped = !!props.mappedColumns[h];
                                var isHover = props.hoverColumn === h;
                                var cls = 'simpleimport-preview-th';
                                if (isMapped) cls += ' is-mapped';
                                if (isHover) cls += ' is-hover';
                                return el('th', {
                                    key: h,
                                    className: cls,
                                    onMouseEnter: function () { props.onColumnHover(h); },
                                    onMouseLeave: function () { props.onColumnHover(null); }
                                },
                                    el('span', { className: 'simpleimport-preview-th-name' }, h),
                                    isMapped && el('span', { className: 'simpleimport-preview-th-check', title: 'Mapped' }, '✓')
                                );
                            })
                        )
                    ),
                    el('tbody', null,
                        rows.map(function (row, idx) {
                            return el('tr', { key: idx },
                                el('td', { className: 'simpleimport-preview-td-row' }, idx + 1),
                                headers.map(function (h) {
                                    var val = row[h];
                                    if (val === undefined || val === null) val = '';
                                    var display = String(val);
                                    var truncated = display.length > 60;
                                    if (truncated) display = display.substring(0, 60) + '…';
                                    var isHover = props.hoverColumn === h;
                                    var isMapped = !!props.mappedColumns[h];
                                    var cls = 'simpleimport-preview-td';
                                    if (isMapped) cls += ' is-mapped';
                                    if (isHover) cls += ' is-hover';
                                    return el('td', {
                                        key: h,
                                        className: cls,
                                        title: truncated ? String(val) : undefined,
                                        onMouseEnter: function () { props.onColumnHover(h); },
                                        onMouseLeave: function () { props.onColumnHover(null); }
                                    }, display || el('span', { className: 'simpleimport-preview-empty-cell' }, '—'));
                                })
                            );
                        })
                    )
                )
            )
        );
    }

    /**
     * Product preview card - sits in the right sidebar below PreviewSidebar.
     * Shows a styled product-card mockup based on the current mapping applied
     * to a sample row. Lets users navigate between rows with arrow buttons
     * so they can spot-check that mappings produce the right output across
     * different rows in the file.
     *
     * Available in BOTH free and Pro - this is a visibility/trust feature, not
     * a paid moat. Showing the mapping result in a polished way helps every
     * user, and pre-purchase users are more likely to upgrade when they trust
     * what they see.
     */
    function ProductPreviewCard(props) {
        var headers = props.headers || [];
        var rows = props.rows || [];
        var mapping = props.mapping || {};
        var contentType = props.contentType || 'product';

        var rowIndex = useState(0);
        var setRowIndex = rowIndex[1]; rowIndex = rowIndex[0];

        if (rows.length === 0) {
            return null;
        }

        // Clamp rowIndex
        var safeIdx = Math.max(0, Math.min(rowIndex, rows.length - 1));
        var row = rows[safeIdx];

        // Resolve an expression like "[Title]" or "[firstname] [lastname]" against the row.
        // IMPORTANT: row is an OBJECT keyed by column name (matches renderExpression elsewhere).
        function resolve(expr) {
            if (!expr) return '';
            if (typeof expr !== 'string') return '';
            expr = expr.trim();
            if (expr.indexOf('[') === -1) {
                return row[expr] !== undefined && row[expr] !== null ? String(row[expr]) : '';
            }
            return expr.replace(/\[\s*([^\[\]]+?)\s*\]/g, function (_, colName) {
                return row[colName] !== undefined && row[colName] !== null ? String(row[colName]) : '';
            }).replace(/\\\[/g, '[').replace(/\\\]/g, ']');
        }

        function field(key) {
            return resolve(mapping[key] || '').trim();
        }

        var name = field('name') || field('title') || field('post_title');
        var sku = field('sku');
        var regularPrice = field('regular_price') || field('price');
        var salePrice = field('sale_price');
        var stockQty = field('stock_quantity') || field('stock');
        var brand = field('brand') || field('brand_name');
        var imageUrl = field('images') || field('image') || field('image_url') || field('featured_image');
        var shortDesc = field('short_description');
        var category = field('product_cat') || field('category');

        if (imageUrl && imageUrl.indexOf(',') !== -1) {
            imageUrl = imageUrl.split(',')[0].trim();
        }
        var hasValidImage = imageUrl && /^https?:\/\//i.test(imageUrl);

        var hasRequiredMappings = name || sku;
        if (!hasRequiredMappings) {
            return el('aside', { className: 'simpleimport-product-preview simpleimport-product-preview-empty' },
                el('div', { className: 'simpleimport-product-preview-header' },
                    el('span', { className: 'simpleimport-product-preview-label' }, '🛍️ Live preview')
                ),
                el('div', { className: 'simpleimport-product-preview-empty-msg' },
                    el('div', { className: 'simpleimport-product-preview-empty-icon' }, '📋'),
                    el('div', { className: 'simpleimport-product-preview-empty-text' },
                        'Map the SKU or Name column to see a preview'
                    )
                )
            );
        }

        function formatPrice(raw) {
            if (!raw) return null;
            var cleaned = String(raw).replace(/[^0-9.,\-]/g, '').trim();
            if (!cleaned) return null;
            return '$' + cleaned;
        }
        var displayPrice = formatPrice(regularPrice);
        var displaySalePrice = formatPrice(salePrice);

        return el('aside', { className: 'simpleimport-product-preview' },
            el('div', { className: 'simpleimport-product-preview-header' },
                el('span', { className: 'simpleimport-product-preview-label' },
                    contentType === 'product' ? '🛍️ Live preview' : '📄 Live preview'
                ),
                el('span', { className: 'simpleimport-product-preview-row-meta' },
                    'Row ', (safeIdx + 1), ' of ', rows.length
                )
            ),

            el('div', { className: 'simpleimport-product-preview-card' },
                hasValidImage
                    ? el('div', { className: 'simpleimport-product-preview-image-wrap' },
                          el('img', {
                              className: 'simpleimport-product-preview-image',
                              src: imageUrl,
                              alt: name || 'Product preview',
                              onError: function (e) {
                                  e.target.style.display = 'none';
                                  if (e.target.nextSibling) e.target.nextSibling.style.display = 'flex';
                              }
                          }),
                          el('div', { className: 'simpleimport-product-preview-image-fallback', style: { display: 'none' } },
                              el('div', { className: 'simpleimport-product-preview-placeholder-icon' }, '🖼️'),
                              el('div', { className: 'simpleimport-product-preview-placeholder-text' }, 'No image preview')
                          )
                      )
                    : el('div', { className: 'simpleimport-product-preview-image-wrap' },
                          el('div', { className: 'simpleimport-product-preview-image-fallback' },
                              el('div', { className: 'simpleimport-product-preview-placeholder-icon' }, '📦'),
                              el('div', { className: 'simpleimport-product-preview-placeholder-text' },
                                  imageUrl ? 'Image URL is not a link' : 'No image mapped'
                              )
                          )
                      ),

                el('div', { className: 'simpleimport-product-preview-body' },
                    el('div', { className: 'simpleimport-product-preview-name' }, name || el('em', { style: { color: '#9b9285', fontWeight: 400 } }, '(no name on this row)')),
                    brand ? el('div', { className: 'simpleimport-product-preview-brand' }, brand) : null,

                    (displayPrice || displaySalePrice) ? el('div', { className: 'simpleimport-product-preview-prices' },
                        displaySalePrice
                            ? [
                                el('span', { key: 'sale', className: 'simpleimport-product-preview-sale' }, displaySalePrice),
                                displayPrice ? el('span', { key: 'reg', className: 'simpleimport-product-preview-regular-strike' }, displayPrice) : null
                              ]
                            : el('span', { className: 'simpleimport-product-preview-regular' }, displayPrice)
                    ) : null,

                    el('div', { className: 'simpleimport-product-preview-meta' },
                        sku ? el('span', { key: 'sku', className: 'simpleimport-product-preview-meta-item' },
                            el('strong', null, 'SKU:'), ' ', sku
                        ) : null,
                        stockQty ? el('span', { key: 'stock', className: 'simpleimport-product-preview-meta-item' },
                            el('strong', null, 'Stock:'), ' ', stockQty
                        ) : null,
                        category ? el('span', { key: 'cat', className: 'simpleimport-product-preview-meta-item' },
                            el('strong', null, 'Category:'), ' ', category
                        ) : null
                    ),

                    shortDesc ? el('div', { className: 'simpleimport-product-preview-desc' },
                        shortDesc.length > 240 ? shortDesc.substring(0, 240) + '…' : shortDesc
                    ) : null
                )
            ),

            rows.length > 1 && el('div', { className: 'simpleimport-product-preview-nav' },
                el('button', {
                    type: 'button',
                    className: 'simpleimport-product-preview-nav-btn',
                    onClick: function () { setRowIndex(safeIdx === 0 ? rows.length - 1 : safeIdx - 1); },
                    title: 'Previous row',
                    'aria-label': 'Previous row'
                }, '←'),
                el('span', { className: 'simpleimport-product-preview-nav-status' },
                    (safeIdx + 1) + ' / ' + rows.length
                ),
                el('button', {
                    type: 'button',
                    className: 'simpleimport-product-preview-nav-btn',
                    onClick: function () { setRowIndex(safeIdx === rows.length - 1 ? 0 : safeIdx + 1); },
                    title: 'Next row',
                    'aria-label': 'Next row'
                }, '→')
            )
        );
    }

    /**
     * Variation tree panel - shows parent products and their variations as a tree,
     * based on the current sample rows + active mapping.
     *
     * Reads from `props.mapping` (so it updates live when the user changes which
     * column maps to parent_sku) and falls back to the auto-detected column from
     * `props.variationConfig`.
     */
    function VariationTreePanel(props) {
        var rows = props.rows || [];
        var mapping = props.mapping || {};
        var cfg = props.variationConfig || {};

        // Tiny expression renderer (mirror of PHP ExpressionEngine, JS-side)
        function renderExpr(expr, row) {
            if (!expr) return '';
            expr = String(expr).trim();
            if (expr === '') return '';
            if (expr.indexOf('[') === -1) {
                return row[expr] !== undefined ? String(row[expr]) : '';
            }
            return expr.replace(/\[\s*([^\[\]]+?)\s*\]/g, function (_, col) {
                return row[col] !== undefined ? String(row[col]) : '';
            }).replace(/\\\[/g, '[').replace(/\\\]/g, ']');
        }

        // Resolve the parent_sku expression: user mapping wins.
        // It may be plain ('parent_sku') or bracketed ('[parent_sku]').
        var parentExpr = mapping.parent_sku || cfg.parent_sku_column || null;
        var skuExpr = mapping.sku || null;
        var nameExpr = mapping.name || null;
        var attrCols = cfg.attribute_columns || {}; // { 'attribute_size': 'size', ... }

        if (!parentExpr) {
            return el('div', { className: 'simpleimport-tree-panel' },
                el('div', { className: 'simpleimport-tree-empty' },
                    el('strong', null, 'Map "Parent SKU" to see the tree'),
                    el('div', { style: { fontSize: 12, color: '#9ca3af', marginTop: 4 } },
                        'Choose which column links variations to their parent.'
                    )
                )
            );
        }

        // Build the tree.
        var parents = {};

        rows.forEach(function (row) {
            var parentSku = renderExpr(parentExpr, row).trim();
            var sku = skuExpr ? renderExpr(skuExpr, row).trim() : '';
            var name = nameExpr ? renderExpr(nameExpr, row).trim() : '';

            if (parentSku === '') {
                // This is a parent row (or a standalone simple product)
                if (sku !== '') {
                    if (!parents[sku]) {
                        parents[sku] = { name: name || sku, sku: sku, variations: [], isStandalone: true };
                    } else {
                        // Already created as a placeholder by a variation - upgrade with real data
                        if (name) parents[sku].name = name;
                        parents[sku].isStandalone = false; // confirmed parent
                    }
                }
            } else {
                // Variation - attach to (or create placeholder for) its parent
                if (!parents[parentSku]) {
                    parents[parentSku] = { name: parentSku, sku: parentSku, variations: [], isStandalone: false, isOrphan: true };
                }
                // Collect attribute values for this variation
                var attrs = [];
                Object.keys(attrCols).forEach(function (col) {
                    var v = row[col];
                    if (v !== undefined && v !== null && String(v).trim() !== '') {
                        attrs.push({ name: attrCols[col], value: String(v).trim() });
                    }
                });
                parents[parentSku].variations.push({
                    sku: sku || '(no SKU)',
                    attributes: attrs
                });
            }
        });

        // Convert to ordered array; group: real parents first, orphans last
        var parentList = Object.keys(parents).map(function (k) { return parents[k]; });
        parentList.sort(function (a, b) {
            if (!!a.isOrphan === !!b.isOrphan) return 0;
            return a.isOrphan ? 1 : -1;
        });

        // Stats
        var variationCount = 0;
        parentList.forEach(function (p) { variationCount += p.variations.length; });

        var parentsWithVariations = parentList.filter(function (p) { return p.variations.length > 0; });

        if (parentsWithVariations.length === 0) {
            return el('div', { className: 'simpleimport-tree-panel' },
                el('div', { className: 'simpleimport-tree-header' },
                    el('span', { className: 'simpleimport-section-label' }, 'Variation tree'),
                    el('span', { className: 'simpleimport-preview-meta' }, 'No variations in sample')
                ),
                el('div', { className: 'simpleimport-tree-empty' },
                    'None of the sample rows have a value in the "',
                    el('code', null, parentExpr),
                    '" column. Either your file has no variations, or you mapped the wrong column.'
                )
            );
        }

        return el('div', { className: 'simpleimport-tree-panel' },
            el('div', { className: 'simpleimport-tree-header' },
                el('span', { className: 'simpleimport-section-label' }, 'Variation tree'),
                el('span', { className: 'simpleimport-preview-meta' },
                    parentsWithVariations.length, ' parent', parentsWithVariations.length === 1 ? '' : 's',
                    ' • ', variationCount, ' variation', variationCount === 1 ? '' : 's'
                )
            ),
            el('div', { className: 'simpleimport-tree-body' },
                parentList.map(function (parent, pIdx) {
                    if (parent.variations.length === 0 && !parent.isStandalone) return null;
                    return el('div', { key: parent.sku + ':' + pIdx, className: 'simpleimport-tree-parent' + (parent.isOrphan ? ' is-orphan' : '') },
                        el('div', { className: 'simpleimport-tree-parent-row' },
                            el('span', { className: 'simpleimport-tree-icon' }, parent.variations.length > 0 ? '📦' : '·'),
                            el('span', { className: 'simpleimport-tree-parent-name' }, parent.name),
                            el('span', { className: 'simpleimport-tree-parent-sku' }, parent.sku),
                            parent.isOrphan && el('span', { className: 'simpleimport-tree-orphan-badge', title: 'Parent row not in this sample - will be auto-created on import' }, 'auto')
                        ),
                        parent.variations.length > 0 && el('ul', { className: 'simpleimport-tree-variations' },
                            parent.variations.map(function (v, vIdx) {
                                return el('li', { key: v.sku + ':' + vIdx, className: 'simpleimport-tree-variation' },
                                    el('span', { className: 'simpleimport-tree-variation-sku' }, v.sku),
                                    v.attributes.length > 0 && el('span', { className: 'simpleimport-tree-variation-attrs' },
                                        v.attributes.map(function (a, aIdx) {
                                            return el('span', { key: a.name + ':' + aIdx, className: 'simpleimport-tree-attr' },
                                                el('span', { className: 'simpleimport-tree-attr-name' }, a.name),
                                                el('span', { className: 'simpleimport-tree-attr-value' }, a.value)
                                            );
                                        })
                                    )
                                );
                            })
                        )
                    );
                })
            ),
            parentList.some(function (p) { return p.isOrphan; }) && el('div', { className: 'simpleimport-tree-footnote' },
                el('span', { className: 'simpleimport-tree-orphan-badge' }, 'auto'),
                ' = parent will be auto-created from variation data if not found'
            )
        );
    }

    // ============== PROGRESS ==============
    function ProgressStep(props) {
        var importData = useState(null); var setImportData = importData[1]; importData = importData[0];
        var logs = useState([]); var setLogs = logs[1]; logs = logs[0];
        var error = useState(null); var setError = error[1]; error = error[0];
        var lastLogId = wp.element.useRef(0);
        var logFilter = useState('all'); var setLogFilter = logFilter[1]; logFilter = logFilter[0];
        var autoScroll = useState(true); var setAutoScroll = autoScroll[1]; autoScroll = autoScroll[0];
        var logContainerRef = wp.element.useRef(null);

        useEffect(function () {
            var cancelled = false;
            var interval = null;
            var errorStreak = 0;
            var finalLogLoaded = false;

            function pollLogs() {
                // Stream new entries only (since the last id we've seen).
                // On first poll, since=0 returns ALL entries oldest-first - which is
                // exactly the order we want to display them. On subsequent polls,
                // since=<highest id so far> returns only new rows since then.
                return api.getLog(props.importId, { since: lastLogId.current, limit: 500 })
                    .then(function (newEntries) {
                        if (cancelled || !newEntries || !newEntries.length) return;
                        // Defensive dedupe: in case of a race / retry, never append
                        // an entry we already have. Use a Set of existing ids.
                        setLogs(function (prev) {
                            var seen = {};
                            prev.forEach(function (l) { seen[l.id] = true; });
                            var additions = newEntries.filter(function (l) { return !seen[l.id]; });
                            if (additions.length === 0) return prev;
                            var merged = prev.concat(additions);
                            // Cap visible entries to 500 to keep DOM manageable
                            if (merged.length > 500) merged = merged.slice(merged.length - 500);
                            return merged;
                        });
                        // Update lastLogId to the highest id we just received
                        var maxId = lastLogId.current;
                        newEntries.forEach(function (l) {
                            var id = parseInt(l.id, 10);
                            if (id > maxId) maxId = id;
                        });
                        lastLogId.current = maxId;
                    })
                    .catch(function () { /* tolerate poll errors during finalization */ });
            }

            function poll() {
                api.getImport(props.importId).then(function (d) {
                    if (cancelled) return;
                    setImportData(d);
                    setError(null);
                    errorStreak = 0;

                    // Always poll logs alongside status. During active runs this
                    // streams new rows in; on completion it picks up the final entries.
                    pollLogs();

                    // Import terminal states: stop polling and pull logs once more
                    if (d.status === 'completed' || d.status === 'failed' || d.status === 'cancelled') {
                        if (interval) clearInterval(interval);
                        if (!finalLogLoaded) {
                            finalLogLoaded = true;
                            // Final sweep to capture any rows logged in the gap
                            setTimeout(function () { pollLogs(); }, 500);
                        }
                        return;
                    }

                    // 'deleted' = finalization done, record will vanish soon.
                    // Stop polling immediately and bounce back to list.
                    if (d.status === 'deleted') {
                        if (interval) clearInterval(interval);
                        // Brief delay so user sees final state before navigating away
                        setTimeout(function () {
                            if (!cancelled && props.onDone) props.onDone();
                        }, 1500);
                    }
                }).catch(function (e) {
                    if (cancelled) return;
                    errorStreak++;

                    // Any error after we've already loaded data (most likely 404
                    // because record was finalized) -> treat as "done" and go back.
                    if (importData && (importData.status === 'deleted' || importData.status === 'deleting' || importData.status === 'completed')) {
                        if (interval) clearInterval(interval);
                        if (props.onDone) props.onDone();
                        return;
                    }

                    if (errorStreak >= 3 && !importData) {
                        if (interval) clearInterval(interval);
                        setError('Could not load import status. The record may have been removed.');
                        setTimeout(function () {
                            if (!cancelled && props.onDone) props.onDone();
                        }, 2000);
                    }
                });
            }

            poll();
            interval = setInterval(poll, 2000);
            return function () { cancelled = true; if (interval) clearInterval(interval); };
        }, [props.importId]);

        // Auto-scroll log container to bottom when new logs arrive (only if user
        // hasn't manually scrolled away from the bottom).
        wp.element.useEffect(function () {
            if (!autoScroll || !logContainerRef.current) return;
            var elNode = logContainerRef.current;
            elNode.scrollTop = elNode.scrollHeight;
        }, [logs.length, autoScroll]);

        function onLogScroll(e) {
            var elNode = e.target;
            // If user scrolls within 40px of the bottom, keep auto-scroll on;
            // otherwise turn it off (they're inspecting older entries)
            var nearBottom = (elNode.scrollHeight - elNode.scrollTop - elNode.clientHeight) < 40;
            if (autoScroll !== nearBottom) setAutoScroll(nearBottom);
        }

        if (!importData) {
            // If the record was already removed by finalizeRemove, the API returns 404.
            // Treat that as "deletion finished" and bounce back to the list.
            return el('div', { className: 'simpleimport-card' },
                el(Spinner), el('p', null, 'Loading...')
            );
        }

        var status = importData.status;
        var total = parseInt(importData.total_rows || 0, 10);
        var processed = parseInt(importData.processed_rows || 0, 10);
        var success = parseInt(importData.success_rows || 0, 10);
        var updated = parseInt(importData.updated_rows || 0, 10);
        var skipped = parseInt(importData.skipped_rows || 0, 10);
        var failed = parseInt(importData.failed_rows || 0, 10);
        var isRunning = status === 'pending' || status === 'running';
        var isPaused = status === 'paused';
        var isDeleting = status === 'deleting';
        var isDeleted = status === 'deleted';
        var isDone = status === 'completed';
        var isFailed = status === 'failed';
        var isCancelled = status === 'cancelled';
        var isActive = isRunning || isDeleting;
        var isTerminal = isDone || isFailed || isCancelled || isDeleted;

        // Force 100% on terminal states so the bar reads as complete
        var pct;
        if (isTerminal) {
            pct = 100;
        } else if (total > 0) {
            pct = Math.min(100, Math.round((processed / total) * 100));
        } else {
            pct = 0;
        }

        // Choose copy based on whether we're importing or deleting
        var headerText = isRunning ? 'Import in progress' :
                         isPaused ? 'Import paused' :
                         isDeleting ? 'Deleting items' :
                         isDeleted ? 'Deletion complete' :
                         isDone ? 'Import complete' :
                         isFailed ? 'Import failed' :
                         isCancelled ? 'Import cancelled' : 'Import';

        var statValueLabel = (isDeleting || isDeleted) ? 'Deleted' : 'Imported';
        var statValueColor = (isDeleting || isDeleted) ? '#92400e' : '#065f46';
        var statValueBg = (isDeleting || isDeleted) ? '#fef9e7' : '#ecfdf5';

        return el('div', { className: 'simpleimport-card' },
            el('h2', null, headerText),
            // Only show errors during active states - on terminal states a final
            // poll failure usually means the record was removed, which is expected.
            error && isActive && el(Notice, { status: 'error', isDismissible: false }, error),
            el('div', { className: 'simpleimport-progress' },
                el('div', { className: 'simpleimport-progress-bar', style: { width: pct + '%' } }),
                el('div', { className: 'simpleimport-progress-text' }, pct + '%')
            ),
            el('div', { className: 'simpleimport-stats' },
                el('div', { className: 'simpleimport-stat' },
                    el('div', { className: 'stat-value' }, total),
                    el('div', { className: 'stat-label' }, 'Total')
                ),
                el('div', { className: 'simpleimport-stat' },
                    el('div', { className: 'stat-value' }, processed),
                    el('div', { className: 'stat-label' }, 'Processed')
                ),
                el('div', { className: 'simpleimport-stat', style: { background: statValueBg } },
                    el('div', { className: 'stat-value', style: { color: statValueColor } }, success),
                    el('div', { className: 'stat-label' }, (isDeleting || isDeleted) ? statValueLabel : 'Inserted')
                ),
                // Always show Updated and Skipped tiles for non-delete runs - even at 0,
                // they communicate that this is a sync run, not a fresh import. Greyed
                // out when 0 so they don't pull focus.
                !(isDeleting || isDeleted) && el('div', {
                    className: 'simpleimport-stat' + (updated === 0 ? ' is-zero' : ''),
                    style: updated > 0 ? { background: '#eff6fc' } : undefined
                },
                    el('div', { className: 'stat-value', style: updated > 0 ? { color: '#1a5a9e' } : undefined }, updated),
                    el('div', { className: 'stat-label' }, 'Updated')
                ),
                !(isDeleting || isDeleted) && el('div', {
                    className: 'simpleimport-stat' + (skipped === 0 ? ' is-zero' : ''),
                    style: skipped > 0 ? { background: '#fafbfd' } : undefined
                },
                    el('div', { className: 'stat-value', style: skipped > 0 ? { color: '#6b7785' } : undefined }, skipped),
                    el('div', { className: 'stat-label' }, 'Skipped')
                ),
                el('div', { className: 'simpleimport-stat' + (failed === 0 ? ' is-zero' : ''), style: failed > 0 ? { background: '#fef2f2' } : undefined },
                    el('div', { className: 'stat-value', style: { color: failed > 0 ? '#a82e2e' : undefined } }, failed),
                    el('div', { className: 'stat-label' }, 'Failed')
                )
            ),

            // Plain-language summary on completion. Reads more naturally than
            // staring at the tiles - "5 new, 12 updated, 1 skipped" tells the
            // story instantly. Only shown on terminal states.
            isDone && !(isDeleting || isDeleted) && el('div', { className: 'simpleimport-result-summary' },
                el('span', { className: 'simpleimport-result-summary-icon' }, '✓'),
                el('span', { className: 'simpleimport-result-summary-text' },
                    (function () {
                        var parts = [];
                        if (success > 0) parts.push(el('strong', { key: 'i' }, success + ' new ' + (success === 1 ? 'record' : 'records') + ' created'));
                        if (updated > 0) parts.push(el('strong', { key: 'u', style: { color: '#1a5a9e' } }, updated + ' existing ' + (updated === 1 ? 'record' : 'records') + ' updated'));
                        if (skipped > 0) parts.push(el('strong', { key: 's', style: { color: '#6b7785' } }, skipped + ' skipped'));
                        if (failed > 0) parts.push(el('strong', { key: 'f', style: { color: '#a82e2e' } }, failed + ' failed'));
                        if (parts.length === 0) return 'Nothing changed.';
                        // Join with commas + final ", and"
                        var joined = [];
                        parts.forEach(function (p, idx) {
                            if (idx > 0) {
                                joined.push(idx === parts.length - 1 ? ', and ' : ', ');
                            }
                            joined.push(p);
                        });
                        joined.push('.');
                        return joined;
                    })()
                )
            ),
            isActive && el('div', { className: 'simpleimport-background-notice' },
                el('div', { className: 'simpleimport-background-notice-icon' },
                    el(Spinner)
                ),
                el('div', { className: 'simpleimport-background-notice-text' },
                    el('strong', null,
                        isDeleting ? 'Deleting in the background' : 'Running in the background'
                    ),
                    el('div', { className: 'simpleimport-background-notice-detail' },
                        'Safe to close this tab, navigate away, or sleep your computer — the ',
                        isDeleting ? 'deletion' : 'import',
                        ' will keep running on the server. ',
                        'Come back any time to check progress.'
                    )
                )
            ),
            isDone && el(Notice, { status: 'success', isDismissible: false },
                'Done! Imported ' + success + ' items.' +
                (failed > 0 ? ' ' + failed + ' rows had errors - see log below.' : '')
            ),
            isDeleted && el(Notice, { status: 'success', isDismissible: false },
                'Deletion complete. Removed ' + success + ' items.' +
                (failed > 0 ? ' ' + failed + ' could not be deleted (they may have been removed already).' : '') +
                ' This record will be cleaned up shortly.'
            ),
            // === LIVE LOG TABLE ===
            // Console-style live view of per-row import activity.
            // - During active runs: auto-scrolls to bottom, shows latest activity
            // - On completion: stays in place for review
            // - User can manually scroll up to inspect; auto-scroll resumes when scrolled to bottom
            // - Filter by status to surface failures / skips quickly
            (function () {
                // Filter logs by chosen status
                var filtered = logs;
                if (logFilter !== 'all') {
                    filtered = logs.filter(function (l) {
                        var msg = (l.message || '').toLowerCase();
                        var level = (l.log_level || '').toLowerCase();
                        if (logFilter === 'imported') return msg.indexOf('imported:') === 0;
                        if (logFilter === 'updated')  return msg.indexOf('updated:') === 0;
                        if (logFilter === 'skipped')  return msg.indexOf('skipped') === 0;
                        if (logFilter === 'failed')   return level === 'error' || level === 'warning';
                        return true;
                    });
                }

                // Counts per filter (for tab badges)
                var counts = { all: logs.length, imported: 0, updated: 0, skipped: 0, failed: 0 };
                logs.forEach(function (l) {
                    var msg = (l.message || '').toLowerCase();
                    var level = (l.log_level || '').toLowerCase();
                    if (msg.indexOf('imported:') === 0) counts.imported++;
                    else if (msg.indexOf('updated:') === 0) counts.updated++;
                    else if (msg.indexOf('skipped') === 0) counts.skipped++;
                    if (level === 'error' || level === 'warning') counts.failed++;
                });

                return el('div', { className: 'simpleimport-live-log' },
                    el('div', { className: 'simpleimport-live-log-header' },
                        el('div', { className: 'simpleimport-live-log-title' },
                            el('span', null, 'Activity'),
                            isRunning && el('span', { className: 'simpleimport-live-log-pulse' }, '● Live')
                        ),
                        el('div', { className: 'simpleimport-live-log-filters' },
                            ['all', 'imported', 'updated', 'skipped', 'failed'].map(function (f) {
                                var c = counts[f];
                                return el('button', {
                                    key: f,
                                    type: 'button',
                                    className: 'simpleimport-live-log-filter' + (logFilter === f ? ' is-active' : ''),
                                    onClick: function () { setLogFilter(f); }
                                },
                                    f.charAt(0).toUpperCase() + f.slice(1),
                                    c > 0 && el('span', { className: 'simpleimport-live-log-filter-count' }, c)
                                );
                            })
                        )
                    ),
                    el('div', {
                        className: 'simpleimport-live-log-body',
                        ref: logContainerRef,
                        onScroll: onLogScroll
                    },
                        filtered.length === 0
                            ? el('div', { className: 'simpleimport-live-log-empty' },
                                isRunning ? 'Waiting for activity…' : 'No matching entries.')
                            : el('table', { className: 'simpleimport-live-log-table' },
                                el('tbody', null, filtered.map(function (log) {
                                    var msg = (log.message || '');
                                    var level = (log.log_level || 'info').toLowerCase();
                                    var rowClass;
                                    var iconChar;
                                    if (msg.indexOf('Imported:') === 0) {
                                        rowClass = 'sl-imported'; iconChar = '+';
                                    } else if (msg.indexOf('Updated:') === 0) {
                                        rowClass = 'sl-updated'; iconChar = '↻';
                                    } else if (msg.indexOf('Skipped') === 0) {
                                        rowClass = 'sl-skipped'; iconChar = '↷';
                                    } else if (level === 'error') {
                                        rowClass = 'sl-failed'; iconChar = '✗';
                                    } else if (level === 'warning') {
                                        rowClass = 'sl-warning'; iconChar = '!';
                                    } else {
                                        rowClass = 'sl-info'; iconChar = '·';
                                    }
                                    return el('tr', { key: log.id, className: rowClass },
                                        el('td', { className: 'sl-icon' }, iconChar),
                                        el('td', { className: 'sl-row' }, '#' + log.row_num),
                                        el('td', { className: 'sl-message' }, msg),
                                        el('td', { className: 'sl-entity' },
                                            log.wc_product_id ? '→ #' + log.wc_product_id : ''
                                        )
                                    );
                                }))
                            )
                    ),
                    !autoScroll && isRunning && el('button', {
                        type: 'button',
                        className: 'simpleimport-live-log-jump',
                        onClick: function () { setAutoScroll(true); }
                    }, '↓ Jump to live')
                );
            })(),

            // === ACTION BUTTONS ===
            // During active or paused state, expose pause/resume/cancel options.
            // On terminal states, just show "Back to imports".
            el('div', { style: { marginTop: 20, display: 'flex', gap: 8, alignItems: 'center' } },
                // Pause button - only while actively running
                isRunning && el(Button, {
                    variant: 'secondary',
                    onClick: function () {
                        if (!window.confirm('Pause this import? The current batch will finish, then no further rows will be processed until you resume.')) return;
                        api.pauseImport(props.importId).then(function () {
                            // Trigger an immediate re-poll so the UI flips to paused state
                            api.getImport(props.importId).then(setImportData);
                        }).catch(function (e) { setError(e.message || 'Pause failed'); });
                    }
                }, '⏸ Pause'),

                // Resume button - only while paused
                isPaused && el(Button, {
                    variant: 'primary',
                    onClick: function () {
                        api.resumeImport(props.importId).then(function () {
                            api.getImport(props.importId).then(setImportData);
                        }).catch(function (e) { setError(e.message || 'Resume failed'); });
                    }
                }, '▶ Resume'),

                // Cancel button - while running OR paused (paused import can be discarded)
                (isRunning || isPaused) && el(Button, {
                    variant: 'tertiary',
                    isDestructive: true,
                    onClick: function () {
                        if (!window.confirm('Cancel this import? Already-imported rows stay in your store. The import record is preserved for reference but cannot be resumed.')) return;
                        api.cancelImport(props.importId).then(function () {
                            api.getImport(props.importId).then(setImportData);
                        }).catch(function (e) { setError(e.message || 'Cancel failed'); });
                    }
                }, 'Cancel import'),

                el(Button, { variant: (isDone || isDeleted) ? 'primary' : 'tertiary', onClick: props.onDone },
                    (isDone || isDeleted) ? 'Back to imports' :
                    isPaused ? 'Back to imports (resume later)' :
                    isDeleting ? 'Run in background' :
                    'Run in background')
            )
        );
    }

    // ============== IMPORT LIST ==============
    function ImportList(props) {
        var imports = useState(null); var setImports = imports[1]; imports = imports[0];
        var busyId = useState(null); var setBusyId = busyId[1]; busyId = busyId[0];
        var confirm = useState(null); var setConfirm = confirm[1]; confirm = confirm[0];
        var err = useState(null); var setErr = err[1]; err = err[0];

        // Bulk selection state. Map id -> true.
        var selected = useState({}); var setSelected = selected[1]; selected = selected[0];
        // Filter for narrowing the list (and for "delete all matching")
        var listFilter = useState('all'); var setListFilter = listFilter[1]; listFilter = listFilter[0];
        // Banner state for success messages
        var notice = useState(null); var setNotice = notice[1]; notice = notice[0];

        function reload() {
            return api.listImports().then(function (rows) {
                setImports(rows);
                // Prune selection of any ids that no longer exist
                setSelected(function (prev) {
                    var ids = {};
                    rows.forEach(function (r) { ids[r.id] = true; });
                    var next = {};
                    Object.keys(prev).forEach(function (id) {
                        if (ids[id]) next[id] = prev[id];
                    });
                    return next;
                });
            }).catch(function () { setImports([]); });
        }

        useEffect(function () { reload(); }, []);

        // Auto-refresh when any import is in a transient state (running, deleting, etc.)
        useEffect(function () {
            if (!imports) return;
            var hasActive = imports.some(function (imp) {
                return imp.status === 'pending' || imp.status === 'running' ||
                       imp.status === 'paused' ||
                       imp.status === 'deleting' || imp.status === 'deleted';
            });
            if (!hasActive) return;
            var interval = setInterval(reload, 2000);
            return function () { clearInterval(interval); };
        }, [imports]);

        function performAction() {
            if (!confirm) return;
            setBusyId(confirm.id);
            setErr(null);
            var promise;
            if (confirm.mode === 'cancel') {
                promise = api.cancelImport(confirm.id);
            } else if (confirm.mode === 'delete') {
                promise = api.deleteImport(confirm.id, false);
            } else if (confirm.mode === 'bulk_delete') {
                // Bulk path: either by selected ids or by filter
                var payload = confirm.byFilter
                    ? { filter: confirm.byFilter, delete_entities: !!confirm.deleteEntities }
                    : { ids: confirm.ids, delete_entities: !!confirm.deleteEntities };
                promise = api.bulkDeleteImports(payload);
            } else {
                setBusyId(null);
                setConfirm(null);
                return;
            }
            promise.then(function (result) {
                setConfirm(null);
                setBusyId(null);
                if (result && result.message) {
                    setNotice({ type: 'success', text: result.message });
                    setTimeout(function () { setNotice(null); }, 6000);
                }
                setSelected({});
                return reload();
            }).catch(function (e) {
                setBusyId(null);
                setErr({ type: 'error', text: e.message || 'Action failed' });
            });
        }

        if (imports === null) return el('div', { className: 'simpleimport-card' }, el(Spinner));

        // === FILTERING ===
        // The filter dropdown narrows what's shown in the table. The bulk
        // "Delete all matching" action operates on the filter, not just the
        // visible page - useful when the orphan count is huge.
        var filtered = imports.filter(function (imp) {
            var totalRows = parseInt(imp.total_rows || 0, 10);
            var successRows = parseInt(imp.success_rows || 0, 10);
            var updatedRows = parseInt(imp.updated_rows || 0, 10);
            var isEmpty = totalRows === 0 && successRows === 0 && updatedRows === 0;
            var name = String(imp.name || '');
            switch (listFilter) {
                case 'empty':            return isEmpty;
                case 'empty_scheduled':  return isEmpty && name.indexOf('Scheduled run:') === 0;
                case 'scheduled':        return name.indexOf('Scheduled run:') === 0;
                case 'failed':           return imp.status === 'failed';
                case 'all':
                default:                 return true;
            }
        });

        // Selection helpers
        var selectedIds = Object.keys(selected).filter(function (id) { return selected[id]; }).map(function (id) { return parseInt(id, 10); });
        var selectedCount = selectedIds.length;
        var allVisibleSelected = filtered.length > 0 && filtered.every(function (imp) { return selected[imp.id]; });

        function toggleOne(id) {
            setSelected(function (prev) {
                var next = Object.assign({}, prev);
                if (next[id]) delete next[id]; else next[id] = true;
                return next;
            });
        }
        function toggleAllVisible() {
            setSelected(function (prev) {
                if (allVisibleSelected) {
                    var next = Object.assign({}, prev);
                    filtered.forEach(function (imp) { delete next[imp.id]; });
                    return next;
                }
                var next = Object.assign({}, prev);
                filtered.forEach(function (imp) { next[imp.id] = true; });
                return next;
            });
        }
        function clearSelection() { setSelected({}); }

        return el('div', null,
            el('div', { className: 'simpleimport-card' },
                el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 16 } },
                    el('h2', { style: { margin: 0 } }, 'Your imports'),
                    el(Button, { variant: 'primary', onClick: props.onNew }, 'New import')
                ),
                err && el(Notice, {
                    status: err.type === 'success' ? 'success' : 'error',
                    onRemove: function () { setErr(null); },
                    isDismissible: true,
                }, err.text),
                notice && el(Notice, {
                    status: notice.type || 'success',
                    onRemove: function () { setNotice(null); },
                    isDismissible: true,
                }, notice.text),
                imports.length === 0 && el('p', { style: { color: '#6b7785' } },
                    'No imports yet. Click "New import" to get started.'
                ),

                // === FILTER + BULK ACTIONS TOOLBAR ===
                imports.length > 0 && el('div', { className: 'simpleimport-list-toolbar' },
                    el('div', { className: 'simpleimport-list-toolbar-filters' },
                        el('label', { className: 'simpleimport-toolbar-label' }, 'Filter:'),
                        el('select', {
                            className: 'simpleimport-form-input',
                            style: { width: 'auto', minWidth: 180 },
                            value: listFilter,
                            onChange: function (e) { setListFilter(e.target.value); }
                        },
                            el('option', { value: 'all' }, 'All imports (' + imports.length + ')'),
                            el('option', { value: 'empty' }, 'Empty (0 rows)'),
                            el('option', { value: 'empty_scheduled' }, 'Empty scheduled runs'),
                            el('option', { value: 'scheduled' }, 'All scheduled runs'),
                            el('option', { value: 'failed' }, 'Failed')
                        ),
                        el('span', { className: 'simpleimport-toolbar-count' },
                            'Showing ' + filtered.length + ' of ' + imports.length
                        )
                    ),
                    el('div', { className: 'simpleimport-list-toolbar-actions' },
                        // "Delete all matching filter" shortcut - operates on the
                        // backend filter, not just visible rows. Big-hammer button
                        // for cleaning up hundreds of orphans at once.
                        listFilter !== 'all' && filtered.length > 0 && el(Button, {
                            variant: 'tertiary', size: 'small', isDestructive: true,
                            onClick: function () {
                                setConfirm({
                                    mode: 'bulk_delete',
                                    byFilter: listFilter === 'empty' ? 'empty'
                                            : listFilter === 'empty_scheduled' ? 'empty_scheduled'
                                            : null,
                                    count: filtered.length,
                                    deleteEntities: false,
                                });
                            }
                        }, '🗑 Delete all ' + filtered.length + ' matching'),

                        // Bulk actions for SELECTED rows
                        selectedCount > 0 && el('span', { className: 'simpleimport-toolbar-selected' },
                            selectedCount + ' selected'
                        ),
                        selectedCount > 0 && el(Button, {
                            variant: 'tertiary', size: 'small',
                            onClick: clearSelection
                        }, 'Clear'),
                        selectedCount > 0 && el(Button, {
                            variant: 'tertiary', size: 'small', isDestructive: true,
                            onClick: function () {
                                setConfirm({
                                    mode: 'bulk_delete',
                                    ids: selectedIds,
                                    count: selectedCount,
                                    deleteEntities: false,
                                });
                            }
                        }, 'Delete ' + selectedCount + ' selected (records only)'),
                        selectedCount > 0 && el(Button, {
                            variant: 'tertiary', size: 'small', isDestructive: true,
                            onClick: function () {
                                setConfirm({
                                    mode: 'bulk_delete',
                                    ids: selectedIds,
                                    count: selectedCount,
                                    deleteEntities: true,
                                });
                            }
                        }, 'Delete ' + selectedCount + ' selected + items')
                    )
                ),

                imports.length > 0 && filtered.length === 0 && el('p', { style: { color: '#6b7785', padding: '20px 0', textAlign: 'center' } },
                    'No imports match this filter.'
                ),

                filtered.length > 0 && el('table', { className: 'simpleimport-mapping-table' },
                    el('thead', null,
                        el('tr', null,
                            el('th', { style: { width: 32 } },
                                el('input', {
                                    type: 'checkbox',
                                    checked: allVisibleSelected,
                                    onChange: toggleAllVisible,
                                    title: allVisibleSelected ? 'Deselect all visible' : 'Select all visible'
                                })
                            ),
                            el('th', null, 'ID'),
                            el('th', null, 'Name'),
                            el('th', null, 'Type'),
                            el('th', null, 'Status'),
                            el('th', null, 'Progress'),
                            el('th', null, 'Created'),
                            el('th', { style: { width: 280 } }, 'Actions')
                        )
                    ),
                    el('tbody', null, filtered.map(function (imp) {
                        var sStyle = {
                            padding: '2px 8px', borderRadius: 10, fontSize: 11, fontWeight: 600,
                            background: imp.status === 'completed' ? '#ecfdf5' :
                                        imp.status === 'running' ? '#eff6fc' :
                                        imp.status === 'paused' ? '#fef9e7' :
                                        imp.status === 'deleting' ? '#fef9e7' :
                                        imp.status === 'deleted' ? '#fef9e7' :
                                        imp.status === 'cancelled' ? '#fef9e7' :
                                        imp.status === 'failed' ? '#fef2f2' :
                                        imp.status === 'draft' ? '#f0f0f1' : '#f7faff',
                            color: imp.status === 'completed' ? '#065f46' :
                                   imp.status === 'running' ? '#0a6e8c' :
                                   imp.status === 'paused' ? '#92400e' :
                                   imp.status === 'deleting' ? '#92400e' :
                                   imp.status === 'deleted' ? '#92400e' :
                                   imp.status === 'cancelled' ? '#92400e' :
                                   imp.status === 'failed' ? '#a82e2e' :
                                   imp.status === 'draft' ? '#4a5560' : '#6b7785'
                        };
                        var typeLabel = imp.content_type || 'product';
                        if (imp.cpt_slug) typeLabel += ':' + imp.cpt_slug;
                        var isBusy = busyId === parseInt(imp.id, 10);
                        var isDraft = imp.status === 'draft';
                        var isDeleting = imp.status === 'deleting' || imp.status === 'deleted';
                        var canCancel = imp.status === 'running' || imp.status === 'pending';
                        // Use entity_count (how many records this import currently OWNS in id_map).
                        // Critical: check for undefined/null explicitly - "0" is a valid value
                        // meaning "this import has lost ownership of all its records" (after a
                        // reimport transferred ownership). Falling back to success_rows on 0
                        // would incorrectly show originals as still owning records they no
                        // longer own.
                        var entityCount;
                        if (imp.entity_count === undefined || imp.entity_count === null) {
                            // Older imports predating the column - estimate from success_rows
                            entityCount = parseInt(imp.success_rows || 0, 10);
                        } else {
                            entityCount = parseInt(imp.entity_count, 10);
                        }
                        var hasEntities = entityCount > 0;
                        var role = imp.role || (imp.parent_import_id ? 'reimport' : 'original');
                        var displayName = imp.name || (role === 'reimport'
                            ? 'Reimport of ' + (imp.parent_name || ('Import #' + imp.parent_import_id))
                            : 'Original Import');

                        return el('tr', {
                            key: imp.id,
                            style: isBusy ? { opacity: 0.5 } : null,
                            className: selected[imp.id] ? 'is-selected' : ''
                        },
                            el('td', null,
                                el('input', {
                                    type: 'checkbox',
                                    checked: !!selected[imp.id],
                                    onChange: function () { toggleOne(imp.id); }
                                })
                            ),
                            el('td', null, '#' + imp.id),
                            el('td', null,
                                el('div', { className: 'simpleimport-name-cell' },
                                    el('span', {
                                        className: 'simpleimport-role-badge simpleimport-role-' + role,
                                        title: role === 'reimport' && imp.parent_name
                                            ? 'Reimport of: ' + imp.parent_name
                                            : (role === 'original' ? 'Created new records in your store' : '')
                                    }, role === 'reimport' ? 'Reimport' : 'Original'),
                                    el(EditableName, {
                                        value: imp.name || '',
                                        placeholder: displayName,
                                        onSave: function (newName) {
                                            return api.renameImport(parseInt(imp.id, 10), newName)
                                                .then(function () { props.onChange && props.onChange(); });
                                        }
                                    })
                                )
                            ),
                            el('td', null, typeLabel),
                            el('td', null, el('span', { style: sStyle }, imp.status)),
                            el('td', null,
                                isDraft
                                    ? el('span', { style: { color: '#9ca3af', fontSize: 12 } }, 'Not started')
                                    : (imp.processed_rows + ' / ' + imp.total_rows)
                            ),
                            el('td', { style: { fontSize: 12, color: '#6b7785' } }, imp.created_at),
                            el('td', null,
                                el('div', { style: { display: 'flex', gap: 4, flexWrap: 'wrap' } },
                                    isDraft
                                        ? el(Button, {
                                            variant: 'tertiary', size: 'small',
                                            onClick: function () { props.onEditDraft(imp.id); }
                                        }, 'Edit draft')
                                        : el(Button, {
                                            variant: 'tertiary', size: 'small',
                                            onClick: function () { props.onView(imp.id); }
                                        }, isDeleting ? 'View progress' : 'View'),
                                    canCancel && el(Button, {
                                        variant: 'tertiary', size: 'small',
                                        disabled: isBusy,
                                        onClick: function () { setConfirm({ id: parseInt(imp.id, 10), mode: 'cancel' }); }
                                    }, 'Cancel'),
                                    !isDeleting && el(Button, {
                                        variant: 'tertiary', size: 'small',
                                        isDestructive: true,
                                        disabled: isBusy,
                                        onClick: function () {
                                            setConfirm({
                                                id: parseInt(imp.id, 10),
                                                mode: 'delete',
                                                hasEntities: hasEntities,
                                                entityCount: entityCount,
                                                typeLabel: typeLabel,
                                                role: role,
                                                displayName: displayName
                                            });
                                        }
                                    }, 'Delete')
                                )
                            )
                        );
                    }))
                )
            ),

            // Confirmation dialog
            confirm && el('div', { className: 'simpleimport-modal-backdrop' },
                el('div', { className: 'simpleimport-modal' },
                    confirm.mode === 'cancel' && el('div', null,
                        el('h3', null, 'Cancel import?'),
                        el('p', null, 'Stops processing remaining rows. Items already imported will stay imported.'),
                        el('div', { className: 'simpleimport-modal-actions' },
                            el(Button, { variant: 'tertiary', onClick: function () { setConfirm(null); } }, 'Never mind'),
                            el(Button, { variant: 'primary', isDestructive: true, onClick: performAction },
                                'Yes, cancel it')
                        )
                    ),
                    confirm.mode === 'delete' && el('div', null,
                        el('h3', null, 'Delete this import?'),
                        // Context line based on role + entity ownership
                        el('p', null,
                            confirm.role === 'reimport'
                                ? 'This is a reimport that updated existing records. You can choose to just remove it from history, or also delete the records it currently owns.'
                                : (confirm.hasEntities
                                    ? 'This is the original import that created ' + confirm.entityCount + ' record' + (confirm.entityCount === 1 ? '' : 's') + ' still in your store.'
                                    : 'A later reimport has taken over the records this import created, so deleting it only removes the history entry.')
                        ),
                        el('div', { style: { background: '#f7faff', padding: 12, borderRadius: 6, marginBottom: 8, border: '1px solid #e4e8ed' } },
                            el('strong', null, 'Delete record only'),
                            el('p', { style: { margin: '4px 0 0', fontSize: 13, color: '#6b7785' } },
                                confirm.hasEntities
                                    ? 'Removes the import from your history. The ' + confirm.entityCount + ' ' + (confirm.typeLabel === 'media' ? 'media file' : 'item') + (confirm.entityCount === 1 ? '' : 's') + ' it currently owns stays in your ' + (confirm.typeLabel === 'media' ? 'Media Library' : 'site') + '.'
                                    : 'Removes the import from your history. No items in your store will change.'
                            )
                        ),
                        confirm.hasEntities && el('div', { style: { background: '#fef2f2', padding: 12, borderRadius: 6, marginBottom: 8, border: '1px solid #fecaca' } },
                            el('strong', { style: { color: '#a82e2e' } }, 'Delete record AND ' + confirm.entityCount + ' ' + (confirm.typeLabel === 'media' ? 'media file' : 'item') + (confirm.entityCount === 1 ? '' : 's')),
                            el('p', { style: { margin: '4px 0 0', fontSize: 13, color: '#6b7785' } },
                                'Also permanently deletes the ' + confirm.entityCount + ' ' + (confirm.typeLabel === 'media' ? 'media file' : 'item') + (confirm.entityCount === 1 ? '' : 's') + ' this import currently owns. Cannot be undone.')
                        ),
                        el('div', { className: 'simpleimport-modal-actions' },
                            el(Button, { variant: 'tertiary', onClick: function () { setConfirm(null); } }, 'Cancel'),
                            el(Button, { variant: 'secondary', onClick: function () {
                                setConfirm(Object.assign({}, confirm, { mode: 'delete_confirmed' }));
                                // Run with delete_entities=false
                                setBusyId(confirm.id);
                                api.deleteImport(confirm.id, false).then(function () {
                                    setConfirm(null);
                                    setBusyId(null);
                                    reload();
                                }).catch(function (e) {
                                    setBusyId(null);
                                    setConfirm(null);
                                    setErr({ type: 'error', text: e.message });
                                });
                            } }, 'Delete record only'),
                            confirm.hasEntities && el(Button, {
                                variant: 'primary',
                                isDestructive: true,
                                onClick: function () {
                                    var id = confirm.id;
                                    setConfirm(null);
                                    setBusyId(id);
                                    api.deleteImport(id, true).then(function () {
                                        setBusyId(null);
                                        // Route to the progress screen which now handles 'deleting' status
                                        props.onView(id);
                                    }).catch(function (e) {
                                        setBusyId(null);
                                        setErr({ type: 'error', text: e.message });
                                    });
                                }
                            }, 'Delete record + items')
                        )
                    ),
                    confirm.mode === 'bulk_delete' && el('div', null,
                        el('h3', null, 'Delete ' + confirm.count + ' import' + (confirm.count === 1 ? '' : 's') + '?'),
                        el('p', null,
                            confirm.byFilter
                                ? 'This will delete all ' + confirm.count + ' imports matching the current filter.'
                                : 'This will delete the ' + confirm.count + ' selected import' + (confirm.count === 1 ? '' : 's') + '.'
                        ),
                        confirm.deleteEntities
                            ? el('div', { style: { background: '#fef2f2', padding: 12, borderRadius: 6, marginBottom: 8, border: '1px solid #fecaca' } },
                                el('strong', { style: { color: '#a82e2e' } }, '⚠ Items will also be deleted'),
                                el('p', { style: { margin: '4px 0 0', fontSize: 13, color: '#6b7785' } },
                                    'For each import, any products/posts/media it currently owns will be permanently removed from your store. This runs in the background and may take several minutes for large batches. Cannot be undone.')
                            )
                            : el('div', { style: { background: '#f7faff', padding: 12, borderRadius: 6, marginBottom: 8, border: '1px solid #e4e8ed' } },
                                el('strong', null, 'Record-only deletion'),
                                el('p', { style: { margin: '4px 0 0', fontSize: 13, color: '#6b7785' } },
                                    'Removes the import records from history only. Any items previously imported stay in your store.')
                            ),
                        confirm.count >= 50 && el(Notice, { status: 'warning', isDismissible: false },
                            'You are deleting a large number of records (' + confirm.count + '). Double-check this is what you want before confirming.'),
                        el('div', { className: 'simpleimport-modal-actions' },
                            el(Button, { variant: 'tertiary', onClick: function () { setConfirm(null); } }, 'Cancel'),
                            el(Button, {
                                variant: 'primary', isDestructive: true,
                                onClick: performAction
                            }, 'Delete ' + confirm.count + ' import' + (confirm.count === 1 ? '' : 's'))
                        )
                    )
                )
            )
        );
    }

    // ============== TEMPLATES TAB ==============

    function TemplatesTab() {
        var templates = useState(null); var setTemplates = templates[1]; templates = templates[0];

        useEffect(function () {
            api.listTemplates().then(setTemplates).catch(function () { setTemplates([]); });
        }, []);

        if (templates === null) return el('div', { className: 'simpleimport-card' }, el(Spinner));

        // Group by sub_type so each variant (simple vs variable) gets its own card.
        // Falls back to content_type if a template doesn't declare a sub_type.
        var bySubType = {};
        templates.forEach(function (t) {
            var key = t.sub_type || t.content_type;
            if (!bySubType[key]) bySubType[key] = [];
            bySubType[key].push(t);
        });

        // Order in which to display cards. Sub-types under each content type appear
        // together; unknown sub-types fall through to the content_type entry.
        var typeOrder = ['product', 'product_variable', 'post', 'page', 'media', 'cpt'];
        var typeMeta = {
            product:          { label: 'Products (simple)',   icon: '🛒', desc: 'Simple WooCommerce products: SKU, name, price, stock, categories, images.' },
            product_variable: { label: 'Products (variable)', icon: '🎨', desc: 'Variable products with attributes like size/color. Parent + variation rows linked by parent_sku.' },
            post:             { label: 'Blog posts',          icon: '📝', desc: 'WordPress posts: title, content, author, categories, featured image.' },
            page:             { label: 'Pages',               icon: '📄', desc: 'WordPress pages with parent-child hierarchy, templates, and menu order.' },
            media:            { label: 'Media library',       icon: '🖼️', desc: 'Bulk import images and files from URLs with titles, alt text, captions.' },
            cpt:              { label: 'Custom post types',   icon: '🧩', desc: 'Any registered CPT with title, content, taxonomies, and meta.' },
        };

        // Standard format order so buttons appear consistently across cards
        var formatOrder = ['csv', 'xlsx', 'json', 'xml'];

        return el('div', { className: 'simpleimport-card' },
            el('h2', { style: { margin: '0 0 8px' } }, 'Templates'),
            el('p', { style: { color: '#6b7785', marginBottom: 20 } },
                'Each template has the right column headers and a few example rows. Download in your preferred format, edit it, then upload through the importer.'
            ),
            el('div', { className: 'simpleimport-templates-grid' },
                typeOrder.map(function (typeKey) {
                    if (!bySubType[typeKey]) return null;
                    var meta = typeMeta[typeKey] || { label: typeKey, icon: '📁', desc: '' };

                    // Sort templates by format order
                    var typeTemplates = bySubType[typeKey].slice().sort(function (a, b) {
                        return formatOrder.indexOf(a.format) - formatOrder.indexOf(b.format);
                    });

                    return el('div', { key: typeKey, className: 'simpleimport-template-card' },
                        el('div', { className: 'simpleimport-template-card-header' },
                            el('span', { className: 'simpleimport-template-card-icon' }, meta.icon),
                            el('h3', { className: 'simpleimport-template-card-title' }, meta.label)
                        ),
                        el('p', { className: 'simpleimport-template-desc' }, meta.desc),
                        el('div', { className: 'simpleimport-template-formats' },
                            el('span', { className: 'simpleimport-template-formats-label' }, 'Download as:'),
                            el('div', { className: 'simpleimport-template-format-buttons' },
                                typeTemplates.map(function (t) {
                                    return el('a', {
                                        key: t.format,
                                        href: api.templateUrl(t.key),
                                        download: t.key + '.' + t.format,
                                        className: 'simpleimport-format-button',
                                        'data-format': t.format,
                                        title: t.description,
                                    },
                                        el('span', { className: 'simpleimport-format-button-icon' }, '↓'),
                                        el('span', null, t.format.toUpperCase())
                                    );
                                })
                            )
                        )
                    );
                })
            )
        );
    }

    // ============== APP ==============
    var STEPS = { LIST: 'list', TYPE: 'type', UPLOAD: 'upload', MAPPING: 'mapping', PROGRESS: 'progress' };

    function App() {
        var activeTab = useState('imports'); var setActiveTab = activeTab[1]; activeTab = activeTab[0];
        var step = useState(STEPS.LIST); var setStep = step[1]; step = step[0];
        var importId = useState(null); var setImportId = importId[1]; importId = importId[0];
        var uploadResult = useState(null); var setUploadResult = uploadResult[1]; uploadResult = uploadResult[0];
        var contentType = useState('product'); var setContentType = contentType[1]; contentType = contentType[0];
        var cptSlug = useState(null); var setCptSlug = cptSlug[1]; cptSlug = cptSlug[0];

        function handleNewImport() {
            setImportId(null); setUploadResult(null);
            setStep(STEPS.TYPE);
        }

        function handleTypeChosen(ct, slug) {
            setContentType(ct);
            setCptSlug(slug);
            setStep(STEPS.UPLOAD);
        }

        function handleUploadComplete(r) {
            setUploadResult(r);
            setImportId(r.import_id);
            setStep(STEPS.MAPPING);
        }

        function handleStart() { setStep(STEPS.PROGRESS); }

        function handleViewImport(id) {
            setImportId(id);
            setStep(STEPS.PROGRESS);
        }

        function handleEditDraft(id) {
            // Fetch the preview/mapping data for an existing draft and route to MappingStep.
            // The preview endpoint returns the same shape as the upload response.
            api.getPreview(id).then(function (r) {
                setImportId(id);
                setUploadResult(r);
                setContentType(r.content_type || 'product');
                setCptSlug(r.cpt_slug || null);
                setStep(STEPS.MAPPING);
            }).catch(function (e) {
                // If preview fails (e.g. source file missing), fall back to progress view
                console.error('Could not load draft for editing:', e);
                handleViewImport(id);
            });
        }

        function handleBackToList() {
            setImportId(null); setUploadResult(null);
            setStep(STEPS.LIST);
        }

        // Brand header. Shows the logo if it was found at install time
        // (window.SmacksSIData.logoUrl is set by the PHP enqueue). Falls
        // back to a clean text-only header otherwise - no broken-image icons.
        var logoUrl = (window.SmacksSIData && window.SmacksSIData.logoUrl) || null;
        var brandName = (window.SmacksSIData && window.SmacksSIData.brandName) || 'Smacks! Simple Importer';

        return el('div', { className: 'simpleimport-app' },
            el('div', { className: 'simpleimport-brand-header' },
                logoUrl && el('img', {
                    className: 'simpleimport-brand-logo',
                    src: logoUrl,
                    alt: brandName + ' logo'
                }),
                el('div', { className: 'simpleimport-brand-text' },
                    el('h1', null, brandName, el('span', { className: 'simpleimport-brand-suffix' }, ' Free')),
                    el('p', { className: 'tagline' }, 'Import products, posts, pages, and media from CSV, XLSX, or XML. Up to 333 rows per file.')
                )
            ),

            el('nav', { className: 'simpleimport-tabs' },
                el('button', {
                    className: 'simpleimport-tab' + (activeTab === 'imports' ? ' active' : ''),
                    onClick: function () { setActiveTab('imports'); if (step !== STEPS.LIST) setStep(STEPS.LIST); }
                }, 'Imports'),
                el('button', {
                    className: 'simpleimport-tab' + (activeTab === 'templates' ? ' active' : ''),
                    onClick: function () { setActiveTab('templates'); }
                }, 'Templates')
            ),

            activeTab === 'templates' && el(TemplatesTab),

            activeTab === 'imports' && step === STEPS.LIST && el(ImportList, {
                onNew: handleNewImport, onView: handleViewImport, onEditDraft: handleEditDraft
            }),
            activeTab === 'imports' && step === STEPS.TYPE && el(ContentTypeStep, {
                onChosen: handleTypeChosen, onCancel: handleBackToList
            }),
            activeTab === 'imports' && step === STEPS.UPLOAD && el(UploadStep, {
                contentType: contentType, cptSlug: cptSlug,
                onComplete: handleUploadComplete,
                onBack: function () { setStep(STEPS.TYPE); },
                onCancel: handleBackToList
            }),
            activeTab === 'imports' && step === STEPS.MAPPING && uploadResult && el(MappingStep, {
                importId: importId, uploadResult: uploadResult,
                onStart: handleStart, onCancel: handleBackToList
            }),
            activeTab === 'imports' && step === STEPS.PROGRESS && importId && el(ProgressStep, {
                importId: importId, onDone: handleBackToList
            })
        );
    }

    function boot() {
        var root = document.getElementById('smackssi-root');
        if (!root) return;
        if (createRoot) createRoot(root).render(el(App));
        else if (render) render(el(App), root);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
