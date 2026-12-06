<div class="modal fade" id="modal-agregar-precio-hora" data-bs-keyboard="false" tabindex="-1"
    aria-labelledby="modalPrecioHoraLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content tamaño-modal hospit rounded-4">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill text-bg-primary p-2">
                        <i class="bi bi-clock-history"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalPrecioHoraLabel">Tarifa por hora</h5>
                        <small class="text-muted">Precio del servicio de hospitalización</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form method="post" id="formCostoHora">
                <div class="modal-body pt-3">
                    <div class="alert alert-light border rounded-3 small mb-3">
                        La tarifa se define en <strong>USD</strong>. La tasa oficial la aplica el sistema;
                        no se edita desde hospitalización.
                    </div>

                    <label class="label-custom" for="inpCostoHMoEx">Tarifa por hora (USD)</label>
                    <div class="input-group mb-3">
                        <span class="input-group-text">$</span>
                        <input type="number" step="0.01" min="0.01" name="precioHorasMoEx"
                            id="inpCostoHMoEx" class="form-control" placeholder="Ej.: 1.00" required>
                        <span class="input-group-text">USD/h</span>
                    </div>

                    <div class="rounded-3 border p-3 small">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Tasa oficial</span>
                            <strong><span id="tasaPrecioHora">—</span> Bs/USD</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <span class="text-muted">Equivalente</span>
                            <strong><span id="equivalenteBsHora">—</span> Bs/h</strong>
                        </div>
                    </div>

                    <!-- Compatibilidad con el JS existente; no se muestran. -->
                    <input type="hidden" id="inpHorasS" value="1">
                    <input type="hidden" id="inpCostoHS" value="0">
                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-modals-cancelar fw-bold rounded-5"
                        data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-modals fw-bold rounded-5" id="btnCH">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
