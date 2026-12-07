Dropzone.autoDiscover = false;

document.addEventListener('DOMContentLoaded', function() {
    //
    // Variables
    //
    const toggles = document.querySelectorAll('[data-toggle="dropzone-custom"]');
    window.uploadedDocumentMap = {};

    //
    // Functions
    //
    function init(el) {
        const form = el.closest('form');
        const message = el.querySelector('.dz-message');
        const template = document.querySelector('#dz-template-' + el.dataset.inputName);
        const preview = el.querySelector('.dz-preview');

        const elementOptions = el.dataset.options ? JSON.parse(el.dataset.options) : {};

        function addInput(target, value) {
            const input = document.createElement('input');

            input.type = 'hidden';
            input.name = el.dataset.inputName;
            input.dataset.target = target;
            input.value = value;

            form?.append(input);
        }

        function toggleProgress(visible) {
            el.querySelectorAll('.progress-container').forEach(container => {
                container.style.display = visible ? 'block' : 'none';
            });

            el.querySelectorAll('.progress').forEach(progress => {
                progress.style.display = visible ? 'flex' : 'none';
            });
        }

        const defaultOptions = {
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content },
            maxFilesize: 20, // MB
            uploadprogress: function(file, progress) {
                toggleProgress(true);

                el.querySelectorAll('[data-dz-uploadprogress]').forEach(bar => {
                    bar.style.width = Math.floor(progress) + '%';
                });
            },
            previewTemplate: (template ?? preview).innerHTML,
            previewsContainer: el.querySelector('.dz-preview-list') ?? preview,
            init: function() {
                const dz = this;

                dz.on('addedfile', function() {
                    message.style.display = 'none';
                });

                dz.on('sending', function(file, xhr, formData) {
                    formData.append('path', el.dataset.imagePath);
                });

                dz.on('error', function(file, error) {
                    alert(error.message ?? error);
                    dz.removeFile(file);
                });

                dz.on('complete', function() {
                    toggleProgress(false);
                });
            },
            success: function(file, response) {
                addInput(file.name, response.name);
                window.uploadedDocumentMap[file.name] = response.name;

                if (file.previewElement) {
                    file.previewElement.querySelector('[data-dz-remove]').style.display = 'block';
                    file.previewElement.classList.add('dz-success');
                }

                message.style.display = 'none';
            },
            removedfile: function(file) {
                file.previewElement?.remove();

                toggleProgress(false);
                message.style.display = 'flex';

                const name = file.file_name ?? window.uploadedDocumentMap[file.name];

                form?.querySelectorAll('input[type="hidden"][data-target]').forEach(input => {
                    if (input.dataset.target === file.name && input.value === String(name)) {
                        input.remove();
                    }
                });

                return this._updateMaxFilesReachedClass();
            },
        };

        const options = Object.assign(elementOptions, defaultOptions);

        // The preview markup doubles as the template, so clear it before Dropzone fills it
        if (!template) preview.innerHTML = '';

        toggleProgress(false);

        // Init dropzone
        const dropzone = new Dropzone(el, options);
        const { image, filename = image } = el.dataset;

        if (image) {
            // Show the current image as if it had just been uploaded
            const mockFile = { name: image, size: 1, accepted: true };

            dropzone.emit('addedfile', mockFile);
            dropzone.emit('thumbnail', mockFile, el.dataset.storageUrl + image);
            dropzone.emit('complete', mockFile);

            addInput(image, filename);
            window.uploadedDocumentMap[image] = filename;

            el.classList.add('dz-max-files-reached');
        }
    }

    //
    // Events
    //
    toggles.forEach(init);
});
