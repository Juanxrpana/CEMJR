<!-- Historial salud para incluir -->
<div class="table table-responsive">
    <table class="exampleTable table table-striped">
        <thead>
            <tr>
                <th class="text-dark">Cédula</th>
                <th class="text-dark">Paciente</th>
                <th class="text-dark">Fecha de control</th>
                <th class="text-dark">Diagnóstico</th>
                <th class="text-dark">Severidad</th>
                <th class="text-dark">Doctor</th>
                <th class="text-dark">Acciones</th>
            </tr>
        </thead>
        <tbody>

        </tbody>
    </table>
</div>

<!-- Detalle de un control del historial. Los datos ya vienen en la fila. -->
<div class="modal fade" id="info-historial" tabindex="-1" aria-labelledby="tituloInfoHistorial" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content tamaño-modal">
            <div class="modal-header">
                <h5 class="modal-title fs-4 fw-bold" id="tituloInfoHistorial">
                    <svg xmlns="http://www.w3.org/2000/svg" width="25" height="25" fill="currentColor"
                        class="bi bi-clipboard2-pulse-fill azul mb-1 me-2" viewBox="0 0 16 16">
                        <path
                            d="M9.5 0a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-5a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5h5Z" />
                        <path
                            d="M3.5 1a1.5 1.5 0 0 0-1.5 1.5v12A1.5 1.5 0 0 0 3.5 16h9a1.5 1.5 0 0 0 1.5-1.5v-12A1.5 1.5 0 0 0 12.5 1h-1v.5A1.5 1.5 0 0 1 10 3H5a1.5 1.5 0 0 1-1.5-1.5V1h-1Z" />
                        <path
                            d="M6 6.5a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5Zm0 2a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5Zm0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5Z" />
                    </svg>
                    Detalle del historial
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-12 col-sm-6"><strong>Paciente:</strong> <span id="historial-paciente"></span></div>
                    <div class="col-12 col-sm-6"><strong>Cédula:</strong> <span id="historial-cedula"></span></div>
                    <div class="col-12 col-sm-6"><strong>Fecha de control:</strong> <span id="historial-fecha"></span></div>
                    <div class="col-12 col-sm-6"><strong>Fecha de regreso:</strong> <span id="historial-regreso"></span></div>
                    <div class="col-12 col-sm-6"><strong>Severidad:</strong> <span id="historial-severidad"></span></div>
                    <div class="col-12 col-sm-6"><strong>Doctor:</strong> <span id="historial-doctor"></span></div>
                </div>

                <div class="info-group mb-3">
                    <h6 class="fw-bold mb-1">Diagnóstico</h6>
                    <p class="parrafo text-break mb-0" id="historial-diagnostico" style="white-space: pre-line;"></p>
                </div>

                <div class="info-group mb-3">
                    <h6 class="fw-bold mb-1">Historia clínica</h6>
                    <p class="parrafo text-break mb-0" id="historial-clinica" style="white-space: pre-line;"></p>
                </div>

                <div class="info-group mb-3">
                    <h6 class="fw-bold mb-1">Medicamentos recetados</h6>
                    <p class="parrafo text-break mb-0" id="historial-medicamentos" style="white-space: pre-line;"></p>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="button" class="btn btn-modals-cancelar" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>
