<div class="legacy-admin-page">
    <x-admin.page-header
        title="{{ __('Edit Blog') }}"
        subtitle="{{ __('Update blog content without leaving the legacy utility layer.') }}"
        kicker="{{ __('Content') }}"
        :back-href="route('blogs.index')"
        back-label="{{ __('Back to Blogs') }}"
    />

    <div class="legacy-admin-form-shell">
        <form wire:submit.prevent="submit" class="space-y-5">
            <div>
                <label class="public-form-label">{{ __('Title') }}</label>
                <input wire:model="title" class="public-input" />
                @error('title')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
            </div>

            <div>
                <label class="public-form-label">{{ __('Subtitle') }}</label>
                <input wire:model="subtitle" class="public-input" />
            </div>

            <div class="grid gap-5 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label class="public-form-label">{{ __('Cover image') }}</label>
                    <input type="file" wire:model="cover_image" class="public-input p-2" />
                    @if ($blog->cover_image)
                        <div class="mt-3">
                            <img src="{{ asset('storage/' . $blog->cover_image) }}" class="h-24 w-36 rounded-2xl object-cover" />
                        </div>
                    @endif
                    @error('cover_image')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>
                <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                    <input type="checkbox" wire:model="is_featured" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                    <span>Feature on the public blog</span>
                </label>
                <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                    <input type="checkbox" wire:model="is_published" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                    <span>Publish to public blog</span>
                </label>
            </div>

            <div>
                <label class="public-form-label">{{ __('Content') }}</label>
                <div wire:ignore class="rounded-2xl border border-slate-200 bg-white p-3">
                    <textarea id="editor-edit" style="display:none;">{{ $content }}</textarea>
                </div>
                @error('content')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('blogs.index') }}" class="legacy-admin-button legacy-admin-button-ghost">{{ __('Cancel') }}</a>
                <button type="submit" class="legacy-admin-button legacy-admin-button-primary">{{ __('Save') }}</button>
            </div>
        </form>

        <script src="https://cdn.ckeditor.com/ckeditor5/43.0.0/ckeditor5.umd.js"></script>
        <link rel="stylesheet" href="https://cdn.ckeditor.com/ckeditor5/43.0.0/ckeditor5.css" />

        <script>
            let ckEditor = null;

            function initializeCKEditor() {
                const {
                    ClassicEditor, Essentials, Paragraph, Bold, Italic, Underline, Strikethrough,
                    Font, List, Link, BlockQuote, Heading, Alignment, CodeBlock, HtmlEmbed,
                    Image, ImageCaption, ImageStyle, ImageToolbar, ImageResize,
                    Indent, HorizontalLine, SpecialCharacters, Table, TableToolbar, MediaEmbed, AutoImage
                } = CKEDITOR;

                if (ckEditor) {
                    ckEditor.destroy();
                    ckEditor = null;
                }

                const editorElement = document.getElementById('editor-edit');
                if (!editorElement) return;

                ClassicEditor
                    .create(editorElement, {
                        plugins: [
                            Essentials, Paragraph, Bold, Italic, Underline, Strikethrough,
                            Font, List, Link, BlockQuote, Heading, Alignment, Indent, CodeBlock,
                            Image, ImageCaption, ImageStyle, ImageToolbar, ImageResize, AutoImage,
                            HorizontalLine, SpecialCharacters, Table, TableToolbar, MediaEmbed, HtmlEmbed
                        ],
                        toolbar: [
                            'heading', '|',
                            'bold', 'italic', 'underline', 'strikethrough', '|',
                            'fontSize', 'fontFamily', '|',
                            'alignment', '|',
                            'link', 'image', 'mediaEmbed', 'table', 'blockQuote', 'codeBlock', '|',
                            'bulletedList', 'numberedList', 'indent', 'outdent', '|',
                            'horizontalLine', 'specialCharacters'
                        ],
                        heading: {
                            options: [
                                { model: 'paragraph', title: 'Paragraph' },
                                { model: 'heading1', view: 'h1', title: 'Heading 1' },
                                { model: 'heading2', view: 'h2', title: 'Heading 2' },
                                { model: 'heading3', view: 'h3', title: 'Heading 3' },
                                { model: 'heading4', view: 'h4', title: 'Heading 4' }
                            ]
                        },
                        fontSize: { options: [10, 12, 14, 'default', 18, 20, 24, 28, 32] },
                        fontFamily: {
                            options: [
                                'default',
                                'Arial, Helvetica, sans-serif',
                                'Courier New, Courier, monospace',
                                'Georgia, serif',
                                'Lucida Console, Monaco, monospace',
                                'Tahoma, sans-serif',
                                'Times New Roman, Times, serif',
                                'Trebuchet MS, sans-serif',
                                'Verdana, sans-serif'
                            ]
                        },
                        image: { toolbar: ['imageTextAlternative', 'imageStyle:full', 'imageStyle:side'] },
                        table: { contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'] },
                        mediaEmbed: { previewsInData: true }
                    })
                    .then(editor => {
                        ckEditor = editor;
                        editor.model.document.on('change:data', () => {
                            const content = editor.getData();
                            window.Livewire.find('{{ $this->getId() }}').set('content', content);
                        });
                    })
                    .catch(error => console.error('CKEditor error:', error));
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initializeCKEditor);
            } else {
                initializeCKEditor();
            }

            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function () {
                    if (ckEditor) {
                        const content = ckEditor.getData();
                        window.Livewire.find('{{ $this->getId() }}').set('content', content);
                    }
                });
            }
        </script>
    </div>
</div>
