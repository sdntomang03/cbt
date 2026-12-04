<link href="https://fastly.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<link href="https://fastly.jsdelivr.net/npm/quill-resize-module@2.1.2/dist/resize.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.0/dist/katex.min.css">

<script src="https://cdn.jsdelivr.net/npm/katex@0.16.0/dist/katex.min.js"></script>

<script>
    window.katex = katex;
</script>

<script src="https://fastly.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script src="https://fastly.jsdelivr.net/npm/quill-resize-module@2.1.2/dist/resize.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<style>
    .ql-toolbar.ql-snow {
        border: none !important;
        border-bottom: 1px solid #f1f5f9 !important;
        background-color: #f8fafc;
        border-radius: 2rem 2rem 0 0;
        padding: 12px 20px;
    }

    .ql-container.ql-snow {
        border: none !important;
        font-family: 'Nunito', sans-serif;
        font-size: 1rem;
    }

    .ql-editor {
        min-height: 300px;
    }

    .option-editor-wrap .ql-editor {
        min-height: 120px !important;
        font-size: 0.875rem;
        padding: 12px;
    }

    .option-editor-wrap .ql-toolbar.ql-snow {
        border-radius: 0 !important;
        padding: 4px 8px !important;
        background: #f8fafc;
        border-bottom: 1px solid #f1f5f9 !important;
    }

    .option-editor-wrap .ql-container.ql-snow {
        border: none !important;
    }

    .ql-editor .active {
        outline: 2px solid rgba(79, 70, 229, 0.5);
    }

    .ql-editor .selected {
        opacity: 0.5;
    }

    .ql-resize-toolbar .btn-alt {
        color: #f59e0b;
        font-weight: bold;
    }

    .ql-customSymbol,
    .ql-editHtml {
        width: 28px !important;
    }

    .ql-customSymbol::after,
    .ql-editHtml::after {
        font-family: 'Nunito', sans-serif;
        font-weight: 900;
        font-size: 15px;
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        transition: color 0.2s;
    }

    .ql-mathTemplate::after {
        font-family: 'Nunito', sans-serif;
        font-weight: 900;
        font-size: 15px;
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        transition: color 0.2s;
    }

    .ql-customSymbol::after {
        content: "Ω";
    }

    .ql-mathTemplate::after {
        content: "fx";
        font-style: italic;
    }

    .ql-editHtml::after {
        content: "</>";
        font-size: 13px;
    }

    .ql-customSymbol:hover::after,
    .ql-editHtml:hover::after,
    .ql-editHtml.ql-active::after {
        color: #4f46e5;
    }

    .ql-mathTemplate:hover::after {
        color: #4f46e5;
    }

    .html-source-editor {
        width: 100%;
        min-height: 300px;
        font-family: 'IBM Plex Mono', monospace;
        font-size: 14px;
        padding: 16px;
        border: none !important;
        background-color: #0f172a;
        color: #38bdf8;
        line-height: 1.6;
        resize: vertical;
        outline: none;
        display: none;
        border-radius: 0 0 2rem 2rem;
    }

    .option-editor-wrap .html-source-editor {
        min-height: 120px;
        border-radius: 0;
    }

    .ql-upload-loading {
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, 0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 100;
        border-radius: inherit;
        font-size: 0.85rem;
        font-weight: 700;
        color: #4f46e5;
        gap: 8px;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }
</style>

<script>
    // ── Setup CSRF Axios ──
axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

// ── Daftarkan Modul Resize secara Global ──
if (window.Quill && window.QuillResize) {
    Quill.register('modules/resize', QuillResize.default);
}

// ── FIX BUG FORMULA: Pendaftaran paksa KaTeX ke Window ──
window.katex = window.katex || katex;

document.addEventListener('alpine:init', () => {
    Alpine.data('questionEditor', (config) => {

        let myEditor          = null;
        let explanationEditor = null;
        let optionEditors     = {};

        // =========================================================
        // UPLOAD GAMBAR KE SERVER (Manual & Snipping Tool)
        // =========================================================
        function uploadImageToServer(file, quill) {
            const savedRange = quill.getSelection() || { index: quill.getLength() };

            const allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowed.includes(file.type)) {
                Swal.fire('Format Tidak Didukung', 'Hanya JPG, PNG, GIF, atau WEBP yang diizinkan.', 'warning');
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                Swal.fire('File Terlalu Besar', 'Ukuran gambar maksimal 2MB.', 'warning');
                return;
            }

            const container = quill.container;
            const loader    = document.createElement('div');
            loader.className = 'ql-upload-loading';
            loader.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="animation:spin 1s linear infinite"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg> Mengupload...';
            container.style.position = 'relative';
            container.appendChild(loader);

            const formData = new FormData();
            formData.append('image', file);

            axios.post('{{ route("admin.soal.upload-image") }}', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            })
            .then(response => {
                const url = response.data.url;
                if (!url) throw new Error('URL tidak ditemukan dalam response server.');
                quill.focus();
                quill.insertEmbed(savedRange.index, 'image', url);
                quill.setSelection(savedRange.index + 1);
            })
            .catch(error => {
                const detail = error.response?.data?.detail
                    || error.response?.data?.error
                    || error.response?.data?.message
                    || error.message
                    || 'Terjadi kesalahan tidak diketahui.';
                Swal.fire('Gagal Upload', detail, 'error');
                console.error('Upload error:', error.response?.data ?? error);
            })
            .finally(() => loader.remove());
        }

        // =========================================================
        // PEMINDAI OTOMATIS: Membersihkan Base64 & Download Eksternal
        // =========================================================
        function scanAndUploadImages(quill) {
            const images = quill.root.querySelectorAll('img');

            images.forEach(img => {
                const src = img.getAttribute('src');

                if (!src || img.dataset.uploading) return;
                // Abaikan jika gambar sudah aman di server kita sendiri (Cegah loop)
                if (src.includes(window.location.hostname) || src.startsWith('/')) return;

                // 1. TANGANI BASE64 (Misal dari Microsoft Word)
                if (src.startsWith('data:image')) {
                    img.dataset.uploading = 'true';
                    img.style.opacity = '0.4';

                    fetch(src)
                        .then(res => res.blob())
                        .then(blob => {
                            const ext = blob.type.split('/')[1] || 'png';
                            const file = new File([blob], `auto-upload.${ext}`, { type: blob.type });

                            const formData = new FormData();
                            formData.append('image', file);

                            return axios.post('{{ route("admin.soal.upload-image") }}', formData, {
                                headers: { 'Content-Type': 'multipart/form-data' },
                            });
                        })
                        .then(response => {
                            if (response.data.url) {
                                const blot = Quill.find(img);
                                if (blot) {
                                    const index = quill.getIndex(blot);
                                    quill.deleteText(index, 1);
                                    quill.insertEmbed(index, 'image', response.data.url);
                                }
                            }
                        })
                        .catch(err => {
                            img.style.opacity = '1';
                            delete img.dataset.uploading;
                            console.error("Gagal convert Base64:", err);
                        });
                }

                // 2. TANGANI URL DARI WEBSITE LAIN (Lempar ke Server Laravel)
                else if (src.startsWith('http')) {
                    img.dataset.uploading = 'true';
                    img.style.opacity = '0.4';

                    axios.post('{{ route("admin.soal.upload-image") }}', {
                        image_url: src
                    })
                    .then(response => {
                        if (response.data.url) {
                            const blot = Quill.find(img);
                            if (blot) {
                                const index = quill.getIndex(blot);
                                quill.deleteText(index, 1);
                                quill.insertEmbed(index, 'image', response.data.url);
                            }
                        }
                    })
                    .catch(err => {
                        img.style.opacity = '1';
                        delete img.dataset.uploading;
                        console.warn("Gambar eksternal gagal di-download, pakai URL asli.");
                    });
                }
            });
        }

        // =========================================================
        // HANDLER CLIPBOARD (COPY-PASTE)
        // =========================================================
        function setupPasteHandler(quill) {
            // 1. PANTAU MS WORD & WEBSITE: Setiap kali ada perubahan isi editor
            quill.on('text-change', function(delta, oldDelta, source) {
                if (source === 'user') {
                    // Beri jeda 200ms agar Quill punya waktu meletakkan HTML dengan rapi
                    setTimeout(() => scanAndUploadImages(quill), 200);
                }
            });

            // 2. PANTAU SNIPPING TOOL: Handle khusus copy-paste File murni
            quill.root.addEventListener('paste', function (e) {
                const clipboardData = e.clipboardData || window.clipboardData;
                if (!clipboardData) return;

                const items = Array.from(clipboardData.items);
                const hasText = items.some(item => item.type === 'text/plain' || item.type === 'text/html');
                const imageItem = items.find(item => item.type.startsWith('image/'));

                if (imageItem && !hasText) {
                    e.stopPropagation();
                    e.preventDefault();

                    const file = imageItem.getAsFile();
                    if (file) {
                        uploadImageToServer(file, quill);
                    }
                }
            }, true);
        }

        // =========================================================
        // HANDLER TOMBOL IMAGE (Klik Manual)
        // =========================================================
        function imageHandler(quillInstance) {
            const input = document.createElement('input');
            input.setAttribute('type', 'file');
            input.setAttribute('accept', 'image/jpeg,image/png,image/gif,image/webp');
            input.click();
            input.onchange = () => {
                const file = input.files[0];
                if (file) uploadImageToServer(file, quillInstance);
            };
        }

        // =========================================================
        // KONFIGURASI RESIZE MODUL
        // =========================================================
        function getResizeConfig() {
            return {
                embedTags: ['VIDEO', 'IFRAME'],
                tools: [
                    'left', 'center', 'right', 'full', 'edit',
                    {
                        text: 'Alt',
                        attrs: { title: 'Set image alt', class: 'btn-alt' },
                        verify(el) { return el && el.tagName === 'IMG'; },
                        handler(evt, btn, el) {
                            const alt = window.prompt('Teks Alt gambar:', el.alt || '');
                            if (alt !== null) el.setAttribute('alt', alt);
                        },
                    },
                ],
            };
        }

        // =========================================================
        // FITUR SIMBOL KHUSUS (Ω)
        // =========================================================
        function openSymbolPicker(quill) {
            const range   = quill.getSelection(true);
            const symbols = ['±','×','÷','≈','≠','≤','≥','∞','∴','°','π','α','β','θ','µ','Ω','∑','∫','√','½','¼','¾'];

            let html = '<div style="display:grid;grid-template-columns:repeat(6,1fr);gap:8px;margin-top:12px">';
            symbols.forEach(s => {
                html += `<button class="symbol-btn" data-val="${s}"
                    style="padding:10px;background:#f8fafc;border:1px solid #e2e8f0;
                           border-radius:8px;font-size:18px;font-weight:900;cursor:pointer">${s}</button>`;
            });
            html += '</div>';

            Swal.fire({
                title: '<span style="font-size:16px;font-weight:900;color:#1e293b">Pilih Simbol</span>',
                html,
                showConfirmButton: false,
                showCloseButton: true,
                didOpen: () => {
                    document.querySelectorAll('.symbol-btn').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const cursor = range ? range.index : quill.getLength();
                            quill.insertText(cursor, btn.getAttribute('data-val'));
                            Swal.close();
                        });
                    });
                }
            });
        }

        function openMathTemplatePicker(quill) {
            const range = quill.getSelection(true);

            // Daftar template LaTeX yang sering digunakan
            const templates = [
                { label: 'Pecahan', val: '\\frac{x}{y}' },
                { label: 'Akar Kuadrat', val: '\\sqrt{x}' },
                { label: 'Akar Pangkat', val: '\\sqrt[n]{x}' },
                { label: 'Pangkat', val: 'x^{y}' },
                { label: 'Indeks Bawah', val: 'x_{y}' },
                { label: 'Integral', val: '\\int_{a}^{b}' },
                { label: 'Limit', val: '\\lim_{x \\to \\infty}' },
                { label: 'Matriks 2x2', val: '\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}' }
            ];

            let html = '<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-top:12px">';
            templates.forEach(t => {
                // Render pratinjau rumus menggunakan KaTeX ke dalam string HTML
                let renderedPreview = '';
                try {
                    renderedPreview = window.katex.renderToString(t.val, { throwOnError: false });
                } catch (e) {
                    renderedPreview = t.val;
                }

                html += `<button class="math-btn" data-val="${t.val}"
                    style="padding:12px 8px;background:#f8fafc;border:1px solid #e2e8f0;
                           border-radius:8px;cursor:pointer;display:flex;flex-direction:column;
                           align-items:center;gap:8px;transition:0.2s;">
                           <span style="font-size:16px;">${renderedPreview}</span>
                           <span style="font-size:11px;color:#64748b;font-weight:700;">${t.label}</span>
                    </button>`;
            });
            html += '</div>';

            Swal.fire({
                title: '<span style="font-size:16px;font-weight:900;color:#1e293b">Pilih Template LaTeX</span>',
                html,
                showConfirmButton: false,
                showCloseButton: true,
                didOpen: () => {
                    // Beri efek hover visual pada tombol
                    document.querySelectorAll('.math-btn').forEach(btn => {
                        btn.addEventListener('mouseenter', () => btn.style.borderColor = '#4f46e5');
                        btn.addEventListener('mouseleave', () => btn.style.borderColor = '#e2e8f0');

                        btn.addEventListener('click', () => {
                            const val = btn.getAttribute('data-val');
                            const cursor = range ? range.index : quill.getLength();

                            // Masukkan sebagai teks biasa yang diapit tanda dolar
const latexText = '$' + val + '$ ';
quill.insertText(cursor, latexText);

// Pindahkan kursor tepat ke dalam rumus agar mudah langsung diedit
// (Mundur sedikit dari ujung string agar kursor berada di dekat huruf x/y)
quill.setSelection(cursor + latexText.length - 2);
                            Swal.close();
                        });
                    });
                }
            });
        }

        // =========================================================
        // FITUR TOGGLE MODE HTML (</>)
        // =========================================================
        function toggleHtmlEdit(quill) {
            const container = quill.container;
            const wrapper   = container.parentNode;

            let txtArea = wrapper.querySelector('.html-source-editor');
            if (!txtArea) {
                txtArea           = document.createElement('textarea');
                txtArea.className = 'html-source-editor custom-scrollbar';
                wrapper.insertBefore(txtArea, container.nextSibling);
                txtArea.addEventListener('input', function () {
                    quill.root.innerHTML = this.value;
                    quill.emitter.emit('text-change');
                });
            }

            const qlEditor   = container.querySelector('.ql-editor');
            const toolbarBtn = quill.getModule('toolbar').container.querySelector('.ql-editHtml');
            const isHtmlMode = txtArea.style.display === 'block';

            if (isHtmlMode) {
                quill.root.innerHTML = txtArea.value;
                txtArea.style.display  = 'none';
                qlEditor.style.display = 'block';
                toolbarBtn.classList.remove('ql-active');
            } else {
                txtArea.value          = quill.root.innerHTML;
                txtArea.style.display  = 'block';
                qlEditor.style.display = 'none';
                toolbarBtn.classList.add('ql-active');
            }
        }

        // =========================================================
        // TOOLBAR MINI (untuk opsi jawaban)
        // =========================================================
        function miniToolbar() {
            return {
                container: [
                    ['bold', 'italic', 'underline'],
                    [{ script: 'sub' }, { script: 'super' }],
                    ['image', 'formula', 'mathTemplate', 'customSymbol', 'editHtml'],
                ],
                handlers: {
                    image()        { imageHandler(this.quill); },
                    customSymbol() { openSymbolPicker(this.quill); },
                    editHtml()     { toggleHtmlEdit(this.quill); },
                    mathTemplate() { openMathTemplatePicker(this.quill); }
                }
            };
        }

        // =========================================================
        // TOOLBAR UTAMA (untuk narasi & penjelasan)
        // =========================================================
        function mainToolbar() {
            return {
                container: [
                    [{ size: [] }],
                    [{ header: [1, 2, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ script: 'sub' }, { script: 'super' }],
                    [{ color: [] }, { background: [] }],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    [{ align: [] }],
                    ['blockquote'],
                  ['link', 'image', 'video', 'formula', 'mathTemplate', 'customSymbol', 'editHtml'],
                    ['clean'],
                ],
                handlers: {
                    image()        { imageHandler(this.quill); },
                    customSymbol() { openSymbolPicker(this.quill); },
                    editHtml()     { toggleHtmlEdit(this.quill); },
                    mathTemplate() { openMathTemplatePicker(this.quill); }
                }
            };
        }

        // =========================================================
        // HELPER: Buat Quill Editor (narasi & penjelasan)
        // =========================================================
        function createEditor(elId, placeholder, initialContent, onChangeCb) {
            const el = document.getElementById(elId);
            if (!el) return null;

            // Masukkan HTML ke DOM sebelum boot Quill untuk menghindari bug tampilan
            el.innerHTML = initialContent || '';

            const editor = new Quill(el, {
                theme: 'snow',
                modules: {
                    formula: true,
                    resize:  getResizeConfig(),
                    toolbar: mainToolbar(),
                },
                placeholder,
            });

            setupPasteHandler(editor);

            editor.on('text-change', () => {
                const html = editor.root.innerHTML;
                onChangeCb(html === '<p><br></p>' ? '' : html);
            });

            // FIX REFERNCE ERROR: Panggil fungsi yang benar
            setTimeout(() => scanAndUploadImages(editor), 500);

            return editor;
        }

        // =========================================================
        // MOUNT QUILL KE ELEMEN OPSI
        // =========================================================
        function mountQuill(key, initialHtml, onChangeCb) {
            if (optionEditors[key]) return;

            const wrapper = document.querySelector(`[data-opt-id="${key}"]`);
            if (!wrapper) return;

            wrapper.querySelector('.ql-toolbar')?.remove();

            let el = wrapper.querySelector('.quill-option-target') || wrapper.querySelector('.ql-container');
            if (!el) return;

            // Masukkan HTML ke DOM sebelum boot Quill
            el.outerHTML = `<div class="quill-option-target">${initialHtml || ''}</div>`;
            el = wrapper.querySelector('.quill-option-target');

            const q = new Quill(el, {
                theme: 'snow',
                modules: {
                    formula: true,
                    toolbar: miniToolbar(),
                    resize: getResizeConfig(),
                }
            });

            q.on('text-change', () => {
                const html = q.root.innerHTML;
                onChangeCb(html === '<p><br></p>' ? '' : html);
            });

            optionEditors[key] = q;
            setupPasteHandler(q);

            // FIX REFERNCE ERROR: Panggil fungsi yang benar
            setTimeout(() => scanAndUploadImages(q), 500);
        }

        // =========================================================
        // STATE & LOGIKA UTAMA ALPINE
        // =========================================================
        return {
            form: {
                type:        'single_choice',
                content:     '',
                explanation: '',
                exam_section_id: '',
                subject_id:  '',
                level_id:    '',
                manual_grading: false,
                max_score: 1,
                options:     [],
            },
            subjects: config.subjects || [],
            levels:   config.levels   || [],
            isSaving: false,
            isGeneratingReference: false,
            types: [
                { id: 'single_choice',  label: 'Pilgan',        icon: 'fa-dot-circle'   },
                { id: 'complex_choice', label: 'PG Kompleks',   icon: 'fa-check-square' },
                { id: 'tkp',            label: 'TKP Berbobot',  icon: 'fa-weight-hanging' },
                { id: 'true_false',     label: 'Benar/Salah',   icon: 'fa-list-ol'      },
                { id: 'matching',       label: 'Menjodohkan',   icon: 'fa-exchange-alt' },
                { id: 'short_answer',   label: 'Isian Singkat', icon: 'fa-keyboard'     },
                { id: 'essay',          label: 'Uraian',        icon: 'fa-align-left'   },
            ],

            init() {
                if (config.isEdit && config.initialData) {
                    this.setupEditData(config.initialData);
                } else {
                    this.resetOptions();
                }
                this.$nextTick(() => this.initEditors());
            },

            setupEditData(q) {
                let opts = [];
                if (q.type === 'matching') {
                    opts = q.matches?.length
                        ? q.matches.map(m => ({ premise_text: m.premise_text, target_text: m.target_text }))
                        : [{ premise_text: '', target_text: '' }];
                } else {
                    opts = q.options?.length
                    ? q.options.map(o => ({ option_text: o.option_text, is_correct: o.is_correct, score_weight: o.score_weight ?? 0 }))
                        : [];
                    if (['essay', 'true_false'].includes(q.type) && !opts.length) {
                        opts = [{ option_text: '', is_correct: 1 }];
                    }
                }
                this.form = {
                    type:        q.type === 'essay' && !q.manual_grading ? 'short_answer' : q.type,
                    content:     q.content     || '',
                    explanation: q.explanation || '',
                    exam_section_id: q.exam_section_id || '',
                    subject_id:  q.subject_id  || '',
                    level_id:    q.level_id    || '',
                    manual_grading: !!q.manual_grading,
                    max_score: q.max_score || 1,
                    options:     opts,
                };
            },

            initEditors() {
                setTimeout(() => {
                    myEditor = createEditor(
                        'editorNarasi',
                        'Ketik narasi pertanyaan di sini...',
                        this.form.content,
                        html => { this.form.content = html; }
                    );

                    explanationEditor = createEditor(
                        'editorPenjelasan',
                        'Ketik pembahasan soal di sini (kosongkan jika tidak ada)...',
                        this.form.explanation,
                        html => { this.form.explanation = html; }
                    );

                    this.initAllOptionEditors();
                }, 100);
            },

            initNarasiEditor() { this.initEditors(); },

            initAllOptionEditors() {
                this.$nextTick(() => {
                    setTimeout(() => {
                        this.form.options.forEach((_, i) => this.mountOptionAt(i));
                    }, 50);
                });
            },

            mountOptionAt(i) {
                if (this.form.type === 'matching') {
                    mountQuill(`opt-${i}-premise`, this.form.options[i].premise_text,
                        html => { this.form.options[i].premise_text = html; });
                    mountQuill(`opt-${i}-target`,  this.form.options[i].target_text,
                        html => { this.form.options[i].target_text  = html; });
                } else {
                    mountQuill(`opt-${i}`, this.form.options[i].option_text,
                        html => { this.form.options[i].option_text = html; });
                }
            },

            destroyOptionEditors() {
                optionEditors = {};
            },

            changeType(type) {
                if (type === this.form.type) return;

                const essayTypes = ['essay', 'short_answer'];
                if (essayTypes.includes(type) && essayTypes.includes(this.form.type)) {
                    this.form.type = type;
                    this.form.manual_grading = type === 'essay';
                    return;
                }

                this.form.type = type;
                this.resetOptions();
            },

            resetOptions() {
                this.destroyOptionEditors();
                this.form.options = [];
                this.form.manual_grading = this.form.type === 'essay';
                this.form.max_score = 1;

                if (['essay', 'short_answer'].includes(this.form.type)) {
                    this.form.options.push({ option_text: '', is_correct: 1 });
                } else if (this.form.type === 'true_false') {
                    for (let i = 0; i < 3; i++)
                        this.form.options.push({ option_text: '', is_correct: 1 });
                } else if (this.form.type === 'matching') {
                    for (let i = 0; i < 3; i++)
                        this.form.options.push({ premise_text: '', target_text: '' });
                } else {
                    for (let i = 0; i < 4; i++)
                        this.form.options.push({ option_text: '', is_correct: i === 0 ? 1 : 0, score_weight: this.form.type === 'tkp' ? 1 : 0 });
                }

                this.$nextTick(() => setTimeout(() => this.initAllOptionEditors(), 100));
            },

            addOption() {
                if (this.form.type === 'matching') {
                    this.form.options.push({ premise_text: '', target_text: '' });
                } else if (['essay', 'short_answer', 'true_false'].includes(this.form.type)) {
                    this.form.options.push({ option_text: '', is_correct: 1 });
                } else {
                    this.form.options.push({ option_text: '', is_correct: 0, score_weight: this.form.type === 'tkp' ? 1 : 0 });
                }
                const newIndex = this.form.options.length - 1;
                this.$nextTick(() => setTimeout(() => this.mountOptionAt(newIndex), 50));
            },

            removeOption(index) {
                if (this.form.type === 'matching') {
                    delete optionEditors[`opt-${index}-premise`];
                    delete optionEditors[`opt-${index}-target`];
                } else {
                    delete optionEditors[`opt-${index}`];
                }
                this.form.options.splice(index, 1);

                this.$nextTick(() => setTimeout(() => {
                    this.destroyOptionEditors();
                    this.initAllOptionEditors();
                }, 50));
            },

            toggleCorrect(index) {
                if (this.form.type === 'complex_choice') {
                    this.form.options[index].is_correct = !this.form.options[index].is_correct;
                } else if (this.form.type !== 'true_false') {
                    this.setCorrect(index);
                }
            },

            setCorrect(index) {
                this.form.options.forEach((option, i) => {
                    option.is_correct = i === index;
                });
            },

            async generateEssayReference() {
                if (!this.form.content.trim() || this.form.content === '<p><br></p>') {
                    return Swal.fire({
                        icon: 'warning',
                        title: 'Pertanyaan belum diisi',
                        text: 'Isi narasi pertanyaan terlebih dahulu sebelum membuat acuan jawaban.'
                    });
                }

                const confirmation = await Swal.fire({
                    title: 'Buat acuan jawaban dengan AI?',
                    text: 'Isi pertanyaan akan dikirim ke DeepSeek. Hasilnya akan dimasukkan ke editor dan tetap dapat Anda tinjau atau ubah sebelum disimpan.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Buat acuan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#4f46e5'
                });
                if (!confirmation.isConfirmed) return;

                this.isGeneratingReference = true;
                try {
                    const response = await axios.post(config.aiReferenceUrl, {
                        question: this.form.content,
                        max_score: this.form.manual_grading ? this.form.max_score : null
                    });
                    const reference = response.data.reference_answer;

                    if (!this.form.options.length) {
                        this.form.options.push({ option_text: '', is_correct: 1 });
                    }
                    this.form.options[0].option_text = reference;
                    this.$nextTick(() => {
                        const editor = optionEditors['opt-0'];
                        if (editor) editor.setText(reference);
                    });

                    await Swal.fire({
                        icon: 'success',
                        title: 'Acuan berhasil dibuat',
                        text: 'Periksa dan sesuaikan acuan jawaban sebelum menyimpan soal.'
                    });
                } catch (error) {
                    Swal.fire(
                        'Gagal membuat acuan',
                        error.response?.data?.message || 'Terjadi kesalahan saat meminta acuan ke AI.',
                        'error'
                    );
                } finally {
                    this.isGeneratingReference = false;
                }
            },

            saveQuestion() {
                if (!this.form.content.trim() || this.form.content === '<p><br></p>') {
                    return Swal.fire({ icon: 'warning', title: 'Oops!', text: 'Isi narasi pertanyaan terlebih dahulu!' });
                }

                this.isSaving = true;

                const toB64 = str => str ? btoa(unescape(encodeURIComponent(str))) : null;

                let payload         = JSON.parse(JSON.stringify(this.form));
                payload.type        = this.form.type === 'short_answer' ? 'short_answer' : this.form.type;
                payload.manual_grading = this.form.type === 'essay';
                payload.max_score   = this.form.type === 'essay' ? this.form.max_score : 1;
                payload.content     = toB64(payload.content);
                payload.explanation = toB64(payload.explanation) ?? null;
                payload.options     = payload.options.map(opt => {
                    const o = { ...opt };
                    if (o.option_text)  o.option_text  = toB64(o.option_text);
                    if (o.premise_text) o.premise_text = toB64(o.premise_text);
                    if (o.target_text)  o.target_text  = toB64(o.target_text);
                    return o;
                });

                const method = config.isEdit ? 'put' : 'post';
                axios[method](config.submitUrl, payload)
                    .then(() => {
                        Swal.fire({ icon: 'success', title: 'Tersimpan!', timer: 1500, showConfirmButton: false })
                            .then(() => { window.location.href = config.redirectUrl; });
                    })
                    .catch(err => {
                        const msg = err.response?.data?.debug_error
                            || err.response?.data?.message
                            || 'Terjadi kesalahan sistem.';
                        Swal.fire({ icon: 'error', title: 'Gagal Menyimpan', text: msg });
                        this.isSaving = false;
                    });
            },
        };
    });
});
</script>