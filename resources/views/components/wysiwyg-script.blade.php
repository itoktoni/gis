@once
@push('scripts')
<script>
    (function () {
        function initOne(el) {
            if (!el || el.dataset.wysiwygInit) return;
            if (window.tinymce && window.tinymce.get && window.tinymce.get(el.id)) return;
            if (!el.id) el.id = 'wysiwyg-' + Math.random().toString(36).slice(2);
            el.dataset.wysiwygInit = '1';
            window.tinymce.init({
                target: el,
                height: 320,
                menubar: false,
                skin_url: '/tinymce/skins/ui/oxide',
                content_css: '/tinymce/skins/content/default/content.min.css',
                plugins: 'lists link image table code autolink fullscreen media',
                toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image table | removeformat code fullscreen',
                branding: false,
                promotion: false,
                relative_urls: false,
                images_upload_url: '/sppd/editor-upload',
                images_upload_credentials: true,
                images_upload_handler: function (blobInfo, progress) {
                    return new Promise(function (resolve, reject) {
                        var xhr = new XMLHttpRequest();
                        xhr.open('POST', '/sppd/editor-upload');
                        xhr.withCredentials = true;
                        var token = document.querySelector('meta[name="csrf-token"]');
                        if (token) xhr.setRequestHeader('X-CSRF-TOKEN', token.getAttribute('content'));
                        xhr.upload.onprogress = function (e) {
                            if (e.lengthComputable && typeof progress === 'function') progress(e.loaded / e.total * 100);
                        };
                        xhr.onload = function () {
                            if (xhr.status < 200 || xhr.status >= 300) return reject('Upload gagal (HTTP ' + xhr.status + ')');
                            try {
                                var json = JSON.parse(xhr.responseText);
                                if (json && json.location) return resolve(json.location);
                            } catch (e) {}
                            reject('Respon upload tidak valid: ' + xhr.responseText);
                        };
                        xhr.onerror = function () { reject('Upload gagal: koneksi bermasalah.'); };
                        var fd = new FormData();
                        fd.append('file', blobInfo.blob(), blobInfo.filename());
                        xhr.send(fd);
                    });
                },
                automatic_uploads: true,
                block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3; Preformatted=pre',
            });
        }

        window.initAllWysiwyg = window.initAllWysiwyg || function () {
            if (!window.tinymce) return;
            document.querySelectorAll('textarea.cms-wysiwyg:not([data-wysiwyg-init])').forEach(initOne);
        };

        if (window.tinymce) window.initAllWysiwyg();
        document.addEventListener('livewire:navigated', function () {
            if (window.tinymce && typeof window.initAllWysiwyg === 'function') window.initAllWysiwyg();
        });
    })();
</script>
@endpush
@endonce
