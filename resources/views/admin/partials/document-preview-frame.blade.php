{{-- Shown inside the document preview window (see document-preview.blade.php) --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Document preview</title>
    <style>
        html, body { margin: 0; height: 100%; background: #f1f3f6; font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #182433; }
        .image { height: 100%; display: flex; align-items: center; justify-content: center; padding: 12px; box-sizing: border-box; }
        .image img { max-width: 100%; max-height: 100%; object-fit: contain; background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .15); cursor: zoom-in; }
        .image.zoomed { display: block; overflow: auto; }
        .image.zoomed img { max-width: none; max-height: none; cursor: zoom-out; }
        .message { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 24px; box-sizing: border-box; }
        .message strong { font-size: 1.05rem; margin-bottom: 6px; }
        .message span { color: #66758c; }
    </style>
</head>
<body>
    @if (!empty($imageUrl))
        <div class="image" id="image">
            <img src="{{ $imageUrl }}" alt="Document image" title="Click to zoom">
        </div>
        <script>
            document.getElementById('image').addEventListener('click', function () {
                this.classList.toggle('zoomed');
            });
        </script>
    @elseif (!empty($unsupported))
        <div class="message">
            <strong>This file can't be previewed in the browser.</strong>
            <span>It's a .{{ $unsupported }} file. Use the Download button to open it.</span>
        </div>
    @else
        <div class="message">
            <strong>{{ $message ?? 'This document could not be shown.' }}</strong>
            <span>There is nothing to preview for this document.</span>
        </div>
    @endif
</body>
</html>
