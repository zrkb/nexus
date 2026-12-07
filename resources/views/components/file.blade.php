@php
    $name = $name ?? 'file';
    $accept = $accept ?? '*';
    $uniqid = uniqid();

    $fileNotExists = is_null($file);
    $fileExists = is_null($file) == false;
@endphp

<div class="upload-box {{ $name }}-upload-box">

    <div class="text-center">
        <img class="upload-preview img-fluid" src="{{ $fileExists ? $file->getUrl() : '' }}" @if ($fileNotExists) style="display: none;" @endif>
    </div>

    <div class="upload-input" @if ($fileExists) style="opacity: 0; height: 1px;" @endif>

        <input type="file" name="{{ $name }}" id="file-{{ $uniqid }}" class="upload-file" accept="{{ $accept }}"  />

        <label for="file-{{ $uniqid }}" class="upload-instructions">
            <div class="upload-icon m-0">
                <h1 class="m-0 display-5">
                    <i class='bx bx-image text-muted'></i>
                </h1>
            </div>

            <span class="upload-dragndrop d-block small">
                {{ $message ?? 'Arrastra una imagen aquí o bien' }}
            </span>
            <span class="btn btn-link mt-1 text-primary">Selecciona un archivo</span>
        </label>
    </div>

    <button type="button" class="btn btn-link text-danger delete-file upload-delete" @if ($fileNotExists) style="display: none;" @endif>
        <i class="bx bx-trash"></i>
    </button>
</div>
<!-- END upload-box -->

@push('scripts')
    <script>
        document.querySelectorAll('.{{ $name }}-upload-box').forEach(function (box) {
            const input     = box.querySelector('input[type="file"]');
            const preview   = box.querySelector('.upload-preview');
            const inputArea = box.querySelector('.upload-input');
            const deleteBtn = box.querySelector('.delete-file');
            const toggle    = (el, visible) => el.style.display = visible ? 'inline-block' : 'none';

            deleteBtn.addEventListener('click', function () {
                inputArea.style.opacity = 1;
                inputArea.style.height = 'auto';
                input.value = '';

                toggle(preview, false);
                preview.removeAttribute('src');
                toggle(deleteBtn, false);

                const remove = document.createElement('input');
                remove.type = 'hidden';
                remove.name = '{{ $name }}-file';
                remove.value = 'remove';
                box.append(remove);
            });

            input.addEventListener('change', function () {
                if (! input.files.length) return;

                const reader = new FileReader();

                reader.onload = function () {
                    inputArea.style.opacity = 0;
                    inputArea.style.height = 0;
                    preview.src = reader.result;

                    toggle(preview, true);
                    toggle(deleteBtn, true);

                    box.querySelectorAll('[type="hidden"][name="{{ $name }}-file"][value="remove"]').forEach(el => el.remove());
                };

                reader.readAsDataURL(input.files[0]);
            });

            box.classList.add('has-advanced-upload');
            ['dragover', 'dragenter'].forEach(name => box.addEventListener(name, () => box.classList.add('is-dragover')));
            ['dragleave', 'dragend', 'drop'].forEach(name => box.addEventListener(name, () => box.classList.remove('is-dragover')));

            // Firefox focus bug fix for file input
            input.addEventListener('focus', () => input.classList.add('has-focus'));
            input.addEventListener('blur', () => input.classList.remove('has-focus'));
        });
    </script>
@endpush
