<!-- Compare Modal -->
<div class="compare-modal-overlay" id="compareModalOverlay">
    <div class="compare-modal">
        <div class="compare-modal-header">
            <h2>🔍 Side-by-Side Comparison</h2>
            <button class="compare-close-btn" onclick="closeCompareModal()">&times;</button>
        </div>
        <div id="compareModalBody"></div>
    </div>
</div>

<!-- Compare Floating Bar -->
<div class="compare-bar" id="compareBar">
    <span class="compare-bar-label">Compare</span>
    <div class="compare-pills" id="comparePills"></div>
    <div class="compare-bar-actions">
        <button class="btn-compare" id="btnOpenCompare" onclick="openCompareModal()" disabled>Compare →</button>
        <button class="btn-clear-compare" onclick="clearCompare()">Clear</button>
    </div>
</div>
