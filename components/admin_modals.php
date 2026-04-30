<!-- ADD/EDIT CAR MODAL -->
<div id="carModal" class="modal-overlay">
    <div class="modal modal-large">
        <div class="modal-header">
            <h2 id="modalTitle">➕ Add New Car</h2>
            <button class="modal-close" onclick="closeCarModal()">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="carForm" class="modal-form">
            <input type="hidden" name="car_id" id="carId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="carName">Car Name</label>
                    <input type="text" name="name" id="carName" required>
                </div>
                <div class="form-group">
                    <label for="carModel">Model</label>
                    <input type="text" name="model" id="carModel" required>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="carPrice">Price (€)</label>
                        <input type="number" name="price" id="carPrice" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="carYear">Year</label>
                        <input type="number" name="year" id="carYear" required>
                    </div>
                    <div class="form-group">
                        <label for="carFuelType">Fuel Type</label>
                        <select name="fuel_type" id="carFuelType" required>
                            <option value="Gasoline">Gasoline</option>
                            <option value="Diesel">Diesel</option>
                            <option value="Electric">Electric</option>
                            <option value="Hybrid">Hybrid</option>
                            <option value="LPG">LPG</option>
                            <option value="CNG">CNG</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="carMileage">Mileage (km)</label>
                        <input type="number" name="mileage" id="carMileage" min="0" placeholder="Optional">
                    </div>
                    <div class="form-group">
                        <label for="carTransmission">Transmission</label>
                        <select name="transmission" id="carTransmission">
                            <option value="Manual">Manual</option>
                            <option value="Automatic">Automatic</option>
                            <option value="Semi-Automatic">Semi-Automatic</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="carColor">Color</label>
                        <input type="text" name="color" id="carColor" placeholder="e.g. Pearl White">
                    </div>
                </div>
                <div class="form-group">
                    <label for="carDescription">Description</label>
                    <textarea name="description" id="carDescription"></textarea>
                </div>

                <!-- Current Images Display - Will be populated by JavaScript -->
                <div id="currentImagesContainer" style="margin-top: 20px; display: none;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: #374151;">Current Images</label>
                    <div id="currentImagesList" style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;"></div>
                </div>

                <div class="form-group">
                    <label for="carImages">Upload New Images</label>
                    <input type="file" name="images[]" id="carImages" multiple accept="image/*">
                    <small style="color: #6b7280; display: block; margin-top: 5px;">You can upload multiple images. Existing images will be preserved.</small>
                </div>

                <!-- Image Preview for new uploads -->
                <div id="imagePreviewContainer" style="margin-top: 15px; display: none;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: #374151;">New Images Preview</label>
                    <div id="imagePreviewList" style="display: flex; flex-wrap: wrap; gap: 15px;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeCarModal()">Cancel</button>
                <button type="submit" name="add_car" id="submitBtn" class="btn-modal btn-modal-primary">➕ Add Car</button>
            </div>
        </form>
    </div>
</div>

<div id="soldModal" class="modal-overlay">
    <div class="modal sold-modal">
        <div class="modal-header">
            <h2>✅ Mark as Sold & Generate Contract</h2>
            <button class="modal-close" onclick="closeSoldModal()">&times;</button>
        </div>
        <form method="POST" id="soldForm" onsubmit="return confirmSoldWithContract();">
            <input type="hidden" name="car_id" id="soldCarId" value="">
            <input type="hidden" name="mark_as_sold" value="1">
            <div class="modal-body">
                <p><strong id="soldCarName"></strong> - Price: <strong id="soldCarPrice"></strong></p>
                <div class="form-group">
                    <label for="customerName">Customer Name *</label>
                    <input type="text" name="customer_name" id="customerName" required>
                </div>
                <div class="form-group">
                    <label for="customerEmail">Customer Email</label>
                    <input type="email" name="customer_email" id="customerEmail">
                </div>
                <div class="form-group">
                    <label for="customerPhone">Customer Phone *</label>
                    <input type="text" name="customer_phone" id="customerPhone" required>
                </div>
                <div class="info-message">
                    <p>📄 A Word document contract will be generated and downloaded automatically.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeSoldModal()">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">✅ Confirm Sale & Generate Contract</button>
            </div>
        </form>
    </div>
</div>

<div id="priceHistoryModal" class="modal-overlay">
    <div class="modal modal-large">
        <div class="modal-header">
            <h2 id="priceHistoryTitle">💰 Price History</h2>
            <button class="modal-close" onclick="closePriceHistoryModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="priceHistoryContent"></div>
            <div style="margin-top: 20px; text-align: center;">
                <a href="#" id="deleteAllHistoryLink" class="btn-action btn-delete" style="display: none;" onclick="return confirm('⚠️ Delete ALL price history for this car? This action cannot be undone.');">🗑️ Delete All History for This Car</a>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-modal btn-modal-secondary" onclick="closePriceHistoryModal()">Close</button>
        </div>
    </div>
</div>

<div id="deleteModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h2>⚠️ Delete Car</h2>
            <button class="modal-close" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete <strong id="deletCarName"></strong>?<br><br><strong style="color: #dc2626;">This action cannot be undone.</strong></p>
        </div>
        <div class="modal-footer">
            <button class="btn-modal btn-modal-secondary" onclick="closeDeleteModal()">❌ Cancel</button>
            <a id="deleteLink" href="#" class="btn-modal btn-modal-danger">🗑️ Delete Permanently</a>
        </div>
    </div>
</div>

<div id="confirmBulkDeleteModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h2>⚠️ Confirm Bulk Delete</h2>
            <button class="modal-close" onclick="closeConfirmBulkDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete <strong id="bulkDeleteCount"></strong> price history entries?<br><br><strong style="color: #dc2626;">This action cannot be undone.</strong></p>
        </div>
        <div class="modal-footer">
            <button class="btn-modal btn-modal-secondary" onclick="closeConfirmBulkDeleteModal()">❌ Cancel</button>
            <button class="btn-modal btn-modal-danger" onclick="submitBulkDelete()">🗑️ Delete Permanently</button>
        </div>
    </div>
</div>
