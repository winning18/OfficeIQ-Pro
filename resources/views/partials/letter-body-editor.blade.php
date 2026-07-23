@php
    $bodyHtmlValue = $bodyHtmlValue ?? '<p></p>';
@endphp

<label class="form-label">Letter body</label>

<div class="border rounded overflow-hidden @error('body_html') border-danger @enderror">
    <div class="btn-toolbar gap-2 p-2 border-bottom bg-light flex-wrap align-items-center" role="toolbar" aria-label="Letter formatting toolbar" id="editorToolbar">
        <select id="headingSelect" class="form-select form-select-sm" style="width: auto;">
            <option value="paragraph">Paragraph</option>
            <option value="1">Heading 1</option>
            <option value="2">Heading 2</option>
            <option value="3">Heading 3</option>
        </select>

        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" data-action="bold" title="Bold"><strong>B</strong></button>
            <button type="button" class="btn btn-outline-secondary" data-action="italic" title="Italic"><em>I</em></button>
            <button type="button" class="btn btn-outline-secondary" data-action="underline" title="Underline"><u>U</u></button>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" data-action="bulletList" title="Bullet list">&bull; List</button>
            <button type="button" class="btn btn-outline-secondary" data-action="orderedList" title="Numbered list">1. List</button>
            <button type="button" class="btn btn-outline-secondary" data-action="outdent" title="Outdent">&larr;&#8942;</button>
            <button type="button" class="btn btn-outline-secondary" data-action="indent" title="Indent">&rarr;&#8942;</button>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" data-action="alignLeft" title="Align left">Left</button>
            <button type="button" class="btn btn-outline-secondary" data-action="alignCenter" title="Align center">Center</button>
            <button type="button" class="btn btn-outline-secondary" data-action="alignRight" title="Align right">Right</button>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" data-action="link" title="Insert/remove link">Link</button>
            <button type="button" class="btn btn-outline-secondary" data-action="horizontalRule" title="Insert divider">&mdash; HR</button>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" data-action="undo" title="Undo">&#8634; Undo</button>
            <button type="button" class="btn btn-outline-secondary" data-action="redo" title="Redo">&#8635; Redo</button>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" data-action="clear" title="Clear formatting">Clear</button>
        </div>
    </div>

    <div id="body_editor" style="background: #fff;"></div>
</div>

<textarea
    name="body_html"
    id="body_html"
    class="d-none"
    required
>{{ $bodyHtmlValue }}</textarea>

@error('body_html')
    <div class="text-danger small mt-1">{{ $message }}</div>
@enderror

<style>
/* TipTap mounts its actual contenteditable (.ProseMirror) as a child of #body_editor,
   so #body_editor is just a plain host — all box styling (padding, min-height, click
   area) belongs on .ProseMirror itself. Styling #body_editor directly left a dead
   padded shell around a smaller editable area: clicking below short content did
   nothing because the click landed outside .ProseMirror's actual bounds. */
#body_editor .ProseMirror {
    min-height: 260px;
    padding: 1rem;
    outline: none;
}
#body_editor h1 { font-size: 1.6rem; font-weight: 700; margin: 0 0 0.6rem; line-height: 1.3; }
#body_editor h2 { font-size: 1.35rem; font-weight: 700; margin: 0 0 0.5rem; line-height: 1.3; }
#body_editor h3 { font-size: 1.15rem; font-weight: 700; margin: 0 0 0.5rem; line-height: 1.3; }
#body_editor p { margin: 0 0 0.6rem; }
#body_editor ul, #body_editor ol { margin: 0 0 0.6rem 1.25rem; padding: 0; }
#body_editor hr { margin: 1rem 0; border: none; border-top: 1px solid #ced4da; }
#body_editor a { color: #0d6efd; text-decoration: underline; }
#editorToolbar .btn.active { background-color: #dee2e6; border-color: #adb5bd; }
</style>

<script type="module">
import { Editor } from 'https://esm.sh/@tiptap/core@2.27.2';
import StarterKit from 'https://esm.sh/@tiptap/starter-kit@2.27.2?deps=@tiptap/core@2.27.2';
import Underline from 'https://esm.sh/@tiptap/extension-underline@2.27.2?deps=@tiptap/core@2.27.2';
import Link from 'https://esm.sh/@tiptap/extension-link@2.27.2?deps=@tiptap/core@2.27.2';
import TextAlign from 'https://esm.sh/@tiptap/extension-text-align@2.27.2?deps=@tiptap/core@2.27.2';

document.addEventListener('DOMContentLoaded', function () {
    const mount = document.getElementById('body_editor');
    const hidden = document.getElementById('body_html');
    const form = hidden.closest('form');
    const toolbar = document.getElementById('editorToolbar');
    const headingSelect = document.getElementById('headingSelect');

    const editor = new Editor({
        element: mount,
        extensions: [
            StarterKit.configure({
                blockquote: false,
                code: false,
                codeBlock: false,
                strike: false,
                heading: { levels: [1, 2, 3] },
            }),
            Underline,
            Link.configure({ openOnClick: false, autolink: false }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
        ],
        content: hidden.value || '<p></p>',
        onUpdate: function () {
            hidden.value = editor.getHTML();
            syncToolbarState();
        },
        onSelectionUpdate: function () {
            syncToolbarState();
        },
    });

    function syncToolbarState() {
        toolbar.querySelectorAll('[data-action]').forEach(function (btn) {
            const action = btn.dataset.action;
            let active = false;

            if (action === 'bold') active = editor.isActive('bold');
            else if (action === 'italic') active = editor.isActive('italic');
            else if (action === 'underline') active = editor.isActive('underline');
            else if (action === 'bulletList') active = editor.isActive('bulletList');
            else if (action === 'orderedList') active = editor.isActive('orderedList');
            else if (action === 'alignLeft') active = editor.isActive({ textAlign: 'left' });
            else if (action === 'alignCenter') active = editor.isActive({ textAlign: 'center' });
            else if (action === 'alignRight') active = editor.isActive({ textAlign: 'right' });
            else if (action === 'link') active = editor.isActive('link');

            btn.classList.toggle('active', active);
        });

        if (editor.isActive('heading', { level: 1 })) headingSelect.value = '1';
        else if (editor.isActive('heading', { level: 2 })) headingSelect.value = '2';
        else if (editor.isActive('heading', { level: 3 })) headingSelect.value = '3';
        else headingSelect.value = 'paragraph';
    }

    headingSelect.addEventListener('change', function () {
        if (this.value === 'paragraph') {
            editor.chain().focus().setParagraph().run();
        } else {
            editor.chain().focus().toggleHeading({ level: parseInt(this.value, 10) }).run();
        }
        syncToolbarState();
    });

    toolbar.querySelectorAll('[data-action]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const action = this.dataset.action;
            const chain = editor.chain().focus();

            if (action === 'bold') chain.toggleBold().run();
            else if (action === 'italic') chain.toggleItalic().run();
            else if (action === 'underline') chain.toggleUnderline().run();
            else if (action === 'bulletList') chain.toggleBulletList().run();
            else if (action === 'orderedList') chain.toggleOrderedList().run();
            else if (action === 'indent') chain.sinkListItem('listItem').run();
            else if (action === 'outdent') chain.liftListItem('listItem').run();
            else if (action === 'alignLeft') chain.setTextAlign('left').run();
            else if (action === 'alignCenter') chain.setTextAlign('center').run();
            else if (action === 'alignRight') chain.setTextAlign('right').run();
            else if (action === 'horizontalRule') chain.setHorizontalRule().run();
            else if (action === 'undo') chain.undo().run();
            else if (action === 'redo') chain.redo().run();
            else if (action === 'clear') chain.clearNodes().unsetAllMarks().run();
            else if (action === 'link') {
                if (editor.isActive('link')) {
                    chain.unsetLink().run();
                } else {
                    const url = window.prompt('Enter URL');
                    if (url) {
                        chain.setLink({ href: url }).run();
                    }
                }
            }

            syncToolbarState();
        });
    });

    form.addEventListener('submit', function () {
        hidden.value = editor.getHTML();
    });

    hidden.value = editor.getHTML();
});
</script>
