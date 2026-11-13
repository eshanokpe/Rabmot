{{--
    Document preview window, included once on every admin page. Any button with
      data-bs-toggle="modal" data-bs-target="#documentPreviewModal"
      data-preview-url="<download URL>" data-preview-title="<document name>"
    opens it; the download route must use the document.preview middleware.
--}}
<div class="modal modal-blur fade" id="documentPreviewModal" tabindex="-1" aria-labelledby="documentPreviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="documentPreviewTitle">Document preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" style="height: 75vh;">
                <iframe id="documentPreviewFrame" title="Document preview" style="width: 100%; height: 100%; border: 0; display: block;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" class="btn btn-primary" id="documentPreviewDownload">Download</a>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('show.bs.modal', function (event) {
        if (event.target.id !== 'documentPreviewModal' || !event.relatedTarget) return;
        const trigger = event.relatedTarget;
        const url = new URL(trigger.dataset.previewUrl, window.location.href);
        url.searchParams.set('preview', '1');

        document.getElementById('documentPreviewTitle').textContent = trigger.dataset.previewTitle || 'Document preview';
        document.getElementById('documentPreviewDownload').href = trigger.dataset.previewUrl;
        document.getElementById('documentPreviewFrame').src = url.toString();
    });

    // Stop loading / free the document when the window closes
    document.addEventListener('hidden.bs.modal', function (event) {
        if (event.target.id === 'documentPreviewModal') {
            document.getElementById('documentPreviewFrame').src = 'about:blank';
        }
    });
</script>
