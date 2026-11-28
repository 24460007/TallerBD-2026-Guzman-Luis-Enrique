<?php
// index.php - Vista principal integrada con SELECT y JOIN en MariaDB
require_once 'conexion.php';

// 1. Consultas de resumen para el Panel Principal (SELECT COUNT)
$totalEquipos      = $pdo->query("SELECT COUNT(*) FROM equipos")->fetchColumn();
$disponibles       = $pdo->query("SELECT COUNT(*) FROM equipos WHERE disponibilidad = 'disponible'")->fetchColumn();
$prestamosActivos  = $pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado_prestamo = 'activo'")->fetchColumn();
$enMantenimiento   = $pdo->query("SELECT COUNT(*) FROM equipos WHERE disponibilidad = 'mantenimiento'")->fetchColumn();

// 2. Consultas SELECT simples para catálogos y selectores
$categorias          = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetchAll();
$encargados          = $pdo->query("SELECT * FROM encargados ORDER BY nombre ASC")->fetchAll();
$encargadosActivos   = $pdo->query("SELECT * FROM encargados WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();
$solicitantes        = $pdo->query("SELECT * FROM solicitantes ORDER BY nombre ASC")->fetchAll();
$solicitantesActivos = $pdo->query("SELECT * FROM solicitantes WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();
$equiposDisponibles  = $pdo->query("SELECT * FROM equipos WHERE disponibilidad = 'disponible' ORDER BY numero_inventario ASC")->fetchAll();

// 3. Consulta INNER JOIN: Equipos con el nombre de su categoría
$sqlEquipos = "SELECT e.*, c.nombre AS nombre_categoria
               FROM equipos e
               INNER JOIN categorias c ON e.id_categoria = c.id_categoria
               ORDER BY e.id_equipo DESC";
$equipos = $pdo->query($sqlEquipos)->fetchAll();

// 4. Consulta múltiple INNER JOIN + LEFT JOIN: Préstamos con equipo, solicitante y encargados
$sqlPrestamos = "SELECT p.*,
                        e.numero_inventario, e.marca, e.modelo,
                        s.nombre AS nombre_solicitante, s.numero_institucional,
                        ee.nombre AS nombre_encargado_entrega,
                        er.nombre AS nombre_encargado_recepcion
                 FROM prestamos p
                 INNER JOIN equipos e ON p.id_equipo = e.id_equipo
                 INNER JOIN solicitantes s ON p.id_solicitante = s.id_solicitante
                 INNER JOIN encargados ee ON p.id_encargado_entrega = ee.id_encargado
                 LEFT JOIN encargados er ON p.id_encargado_recepcion = er.id_encargado
                 ORDER BY p.id_prestamo DESC";
$prestamos = $pdo->query($sqlPrestamos)->fetchAll();

// 5. Préstamos activos (JOIN) para el selector de devoluciones
$sqlActivos = "SELECT p.id_prestamo, e.numero_inventario, e.marca, e.modelo, s.nombre AS nombre_solicitante
               FROM prestamos p
               INNER JOIN equipos e ON p.id_equipo = e.id_equipo
               INNER JOIN solicitantes s ON p.id_solicitante = s.id_solicitante
               WHERE p.estado_prestamo = 'activo'
               ORDER BY p.id_prestamo ASC";
$listaPrestamosActivos = $pdo->query($sqlActivos)->fetchAll();
?>
<!doctype html>
<html lang="es">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ControlTech | Sistema de Control de Aparatos Tecnológicos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  </head>
  <body class="bg-light">

    <!-- BARRA DE NAVEGACIÓN -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top shadow-sm" style="background-color: #0b102c;">
      <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="#panel">
          <i class="bi bi-cpu text-info fs-4"></i>
          <span>ControlTech</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNavegacion">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuNavegacion">
          <ul class="navbar-nav ms-auto gap-1">
            <li class="nav-item"><a class="nav-link" href="#panel"><i class="bi bi-speedometer2 me-1"></i>Panel</a></li>
            <li class="nav-item"><a class="nav-link" href="#prestamos"><i class="bi bi-arrow-left-right me-1"></i>Préstamos</a></li>
            <li class="nav-item"><a class="nav-link" href="#equipos"><i class="bi bi-laptop me-1"></i>Equipos</a></li>
            <li class="nav-item"><a class="nav-link" href="#solicitantes"><i class="bi bi-people me-1"></i>Solicitantes</a></li>
            <li class="nav-item"><a class="nav-link" href="#categorias"><i class="bi bi-tags me-1"></i>Categorías</a></li>
            <li class="nav-item"><a class="nav-link" href="#encargados"><i class="bi bi-person-badge me-1"></i>Encargados</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <main class="container my-4">

      <!-- ALERTAS DE OPERACIÓN SQL -->
      <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($_GET['msg']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['err'])): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($_GET['err']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <!-- SECCIÓN 1: PANEL PRINCIPAL -->
      <section id="panel" class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h4 fw-bold mb-0">Panel Principal</h2>
          <span class="badge bg-success"><i class="bi bi-database-check me-1"></i>Conectado: proyectop</span>
        </div>

        <div class="row g-3">
          <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                  <span class="text-muted small">Total de Equipos</span>
                  <h3 class="fw-bold mb-0"><?= $totalEquipos ?></h3>
                </div>
                <i class="bi bi-pc-display fs-2 text-primary"></i>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                  <span class="text-muted small">Disponibles</span>
                  <h3 class="fw-bold text-success mb-0"><?= $disponibles ?></h3>
                </div>
                <i class="bi bi-check-circle fs-2 text-success"></i>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                  <span class="text-muted small">Préstamos Activos</span>
                  <h3 class="fw-bold text-warning mb-0"><?= $prestamosActivos ?></h3>
                </div>
                <i class="bi bi-clock-history fs-2 text-warning"></i>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                  <span class="text-muted small">En Mantenimiento</span>
                  <h3 class="fw-bold text-danger mb-0"><?= $enMantenimiento ?></h3>
                </div>
                <i class="bi bi-tools fs-2 text-danger"></i>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- SECCIÓN 2: CONTROL DE PRÉSTAMOS Y DEVOLUCIONES -->
      <section id="prestamos" class="mb-5">
        <h2 class="h4 fw-bold mb-3">Control de Préstamos y Devoluciones</h2>

        <div class="row g-4">
          <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white p-2">
                <ul class="nav nav-pills nav-fill small" role="tablist">
                  <li class="nav-item">
                    <button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-salida" type="button">Nuevo Préstamo</button>
                  </li>
                  <li class="nav-item">
                    <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-devolucion" type="button">Registrar Devolución</button>
                  </li>
                </ul>
              </div>

              <div class="card-body tab-content">
                <!-- PESTAÑA 1: REGISTRAR SALIDA -->
                <div class="tab-pane fade show active" id="tab-salida">
                  <form action="procesar.php" method="POST">
                    <input type="hidden" name="accion" value="insertar_prestamo">

                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Equipo Disponible *</label>
                      <select name="id_equipo" class="form-select form-select-sm" required>
                        <option value="" selected disabled>Selecciona equipo...</option>
                        <?php foreach ($equiposDisponibles as $eq): ?>
                          <option value="<?= $eq['id_equipo'] ?>">
                            <?= htmlspecialchars($eq['numero_inventario'] . ' - ' . $eq['marca'] . ' ' . $eq['modelo']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Solicitante *</label>
                      <select name="id_solicitante" class="form-select form-select-sm" required>
                        <option value="" selected disabled>Selecciona solicitante...</option>
                        <?php foreach ($solicitantesActivos as $sol): ?>
                          <option value="<?= $sol['id_solicitante'] ?>">
                            <?= htmlspecialchars($sol['numero_institucional'] . ' - ' . $sol['nombre']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Encargado Entrega *</label>
                      <select name="id_encargado_entrega" class="form-select form-select-sm" required>
                        <option value="" selected disabled>Selecciona encargado...</option>
                        <?php foreach ($encargadosActivos as $enc): ?>
                          <option value="<?= $enc['id_encargado'] ?>">
                            <?= htmlspecialchars($enc['nombre']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Fecha Devolución Prevista *</label>
                      <input type="datetime-local" name="fecha_devolucion_prevista" class="form-control form-control-sm" required>
                    </div>

                    <div class="mb-3">
                      <label class="form-label small fw-semibold">Condición de Entrega</label>
                      <select name="condicion_entrega" class="form-select form-select-sm" required>
                        <option value="excelente">Excelente</option>
                        <option value="buena" selected>Buena</option>
                        <option value="regular">Regular</option>
                        <option value="con_detalles">Con detalles</option>
                      </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100">
                      <i class="bi bi-box-arrow-right me-1"></i>Registrar Salida
                    </button>
                  </form>
                </div>

                <!-- PESTAÑA 2: REGISTRAR DEVOLUCIÓN -->
                <div class="tab-pane fade" id="tab-devolucion">
                  <form action="procesar.php" method="POST">
                    <input type="hidden" name="accion" value="registrar_devolucion">

                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Préstamo Activo *</label>
                      <select name="id_prestamo" class="form-select form-select-sm" required>
                        <option value="" selected disabled>Selecciona préstamo activo...</option>
                        <?php foreach ($listaPrestamosActivos as $pa): ?>
                          <option value="<?= $pa['id_prestamo'] ?>">
                            #<?= $pa['id_prestamo'] ?> | <?= htmlspecialchars($pa['numero_inventario'] . ' (' . $pa['nombre_solicitante'] . ')') ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Encargado Recepción *</label>
                      <select name="id_encargado_recepcion" class="form-select form-select-sm" required>
                        <option value="" selected disabled>Selecciona encargado que recibe...</option>
                        <?php foreach ($encargadosActivos as $enc): ?>
                          <option value="<?= $enc['id_encargado'] ?>">
                            <?= htmlspecialchars($enc['nombre']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Fecha Devolución Real *</label>
                      <input type="datetime-local" name="fecha_devolucion_real" class="form-control form-control-sm" required>
                    </div>

                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Condición de Devolución</label>
                      <select name="condicion_devolucion" class="form-select form-select-sm" required>
                        <option value="excelente">Excelente</option>
                        <option value="buena" selected>Buena</option>
                        <option value="regular">Regular</option>
                        <option value="con_detalles">Con detalles</option>
                      </select>
                    </div>

                    <div class="mb-3">
                      <label class="form-label small fw-semibold">Observaciones de Devolución</label>
                      <textarea name="observaciones_devolucion" class="form-control form-control-sm" rows="2" maxlength="100" placeholder="Opcional (máx. 100 caracteres)"></textarea>
                    </div>

                    <button type="submit" class="btn btn-success btn-sm w-100">
                      <i class="bi bi-box-arrow-in-left me-1"></i>Confirmar Devolución
                    </button>
                  </form>
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white fw-bold">Historial de Préstamos (JOIN)</div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                      <tr>
                        <th>ID</th>
                        <th>Equipo</th>
                        <th>Solicitante</th>
                        <th>Entrega / Recepción</th>
                        <th>Prevista / Real</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($prestamos)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">Sin préstamos registrados.</td></tr>
                      <?php else: ?>
                        <?php foreach ($prestamos as $p): ?>
                          <tr>
                            <td><?= $p['id_prestamo'] ?></td>
                            <td>
                              <strong><?= htmlspecialchars($p['numero_inventario']) ?></strong><br>
                              <span class="text-muted"><?= htmlspecialchars($p['marca'] . ' ' . $p['modelo']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($p['nombre_solicitante']) ?></td>
                            <td>
                              <span class="d-block">Ent: <?= htmlspecialchars($p['nombre_encargado_entrega']) ?></span>
                              <span class="text-muted">Rec: <?= htmlspecialchars($p['nombre_encargado_recepcion'] ?? 'Pendiente') ?></span>
                            </td>
                            <td>
                              <span class="d-block">Prev: <?= date('d/m/y H:i', strtotime($p['fecha_devolucion_prevista'])) ?></span>
                              <?php if ($p['fecha_devolucion_real']): ?>
                                <span class="text-success">Real: <?= date('d/m/y H:i', strtotime($p['fecha_devolucion_real'])) ?></span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <?php
                                $badge = $p['estado_prestamo'] === 'activo' ? 'bg-warning text-dark' : ($p['estado_prestamo'] === 'devuelto' ? 'bg-success' : 'bg-danger');
                              ?>
                              <span class="badge <?= $badge ?>"><?= ucfirst($p['estado_prestamo']) ?></span>
                            </td>
                            <td>
                              <form action="procesar.php" method="POST" onsubmit="return confirm('¿Eliminar este registro de préstamo?');">
                                <input type="hidden" name="accion" value="eliminar_prestamo">
                                <input type="hidden" name="id_prestamo" value="<?= $p['id_prestamo'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar"><i class="bi bi-trash"></i></button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- SECCIÓN 3: INVENTARIO DE EQUIPOS -->
      <section id="equipos" class="mb-5">
        <h2 class="h4 fw-bold mb-3">Inventario de Equipos</h2>

        <div class="row g-4">
          <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white fw-bold">Registrar Equipo</div>
              <div class="card-body">
                <form action="procesar.php" method="POST">
                  <input type="hidden" name="accion" value="insertar_equipo">

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Número de Inventario *</label>
                    <input type="text" name="numero_inventario" class="form-control form-control-sm" maxlength="50" required>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Categoría *</label>
                    <select name="id_categoria" class="form-select form-select-sm" required>
                      <option value="" selected disabled>Selecciona categoría...</option>
                      <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="row g-2 mb-2">
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Marca *</label>
                      <input type="text" name="marca" class="form-control form-control-sm" maxlength="50" required>
                    </div>
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Modelo *</label>
                      <input type="text" name="modelo" class="form-control form-control-sm" maxlength="50" required>
                    </div>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Descripción *</label>
                    <input type="text" name="descripcion" class="form-control form-control-sm" maxlength="100" required>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Número de Serie</label>
                    <input type="text" name="numero_serie" class="form-control form-control-sm" maxlength="50" placeholder="Opcional / Único">
                  </div>

                  <div class="row g-2 mb-3">
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Condición Actual</label>
                      <select name="condicion_actual" class="form-select form-select-sm">
                        <option value="excelente">Excelente</option>
                        <option value="buena" selected>Buena</option>
                        <option value="regular">Regular</option>
                        <option value="con_detalles">Con detalles</option>
                      </select>
                    </div>
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Disponibilidad</label>
                      <select name="disponibilidad" class="form-select form-select-sm">
                        <option value="disponible" selected>Disponible</option>
                        <option value="prestado">Prestado</option>
                        <option value="mantenimiento">Mantenimiento</option>
                        <option value="baja">Baja</option>
                      </select>
                    </div>
                  </div>

                  <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-plus-circle me-1"></i>Guardar Equipo
                  </button>
                </form>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white fw-bold">Equipos Registrados (JOIN con Categorías)</div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                      <tr>
                        <th>ID</th>
                        <th>No. Inv.</th>
                        <th>Categoría</th>
                        <th>Marca / Modelo</th>
                        <th>Condición</th>
                        <th>Disponibilidad (UPDATE)</th>
                        <th>Acciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($equipos)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">Sin equipos registrados.</td></tr>
                      <?php else: ?>
                        <?php foreach ($equipos as $eq): ?>
                          <tr>
                            <td><?= $eq['id_equipo'] ?></td>
                            <td><strong><?= htmlspecialchars($eq['numero_inventario']) ?></strong></td>
                            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($eq['nombre_categoria']) ?></span></td>
                            <td>
                              <?= htmlspecialchars($eq['marca'] . ' ' . $eq['modelo']) ?><br>
                              <small class="text-muted"><?= htmlspecialchars($eq['descripcion']) ?></small>
                            </td>
                            <td><?= ucfirst(str_replace('_', ' ', $eq['condicion_actual'])) ?></td>
                            <td>
                              <form action="procesar.php" method="POST" class="d-flex gap-1">
                                <input type="hidden" name="accion" value="actualizar_estado_equipo">
                                <input type="hidden" name="id_equipo" value="<?= $eq['id_equipo'] ?>">
                                <select name="disponibilidad" class="form-select form-select-sm" onchange="this.form.submit()">
                                  <option value="disponible" <?= $eq['disponibilidad'] === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                                  <option value="prestado" <?= $eq['disponibilidad'] === 'prestado' ? 'selected' : '' ?>>Prestado</option>
                                  <option value="mantenimiento" <?= $eq['disponibilidad'] === 'mantenimiento' ? 'selected' : '' ?>>Mantenimiento</option>
                                  <option value="baja" <?= $eq['disponibilidad'] === 'baja' ? 'selected' : '' ?>>Baja</option>
                                </select>
                              </form>
                            </td>
                            <td>
                              <form action="procesar.php" method="POST" onsubmit="return confirm('¿Eliminar este equipo?');">
                                <input type="hidden" name="accion" value="eliminar_equipo">
                                <input type="hidden" name="id_equipo" value="<?= $eq['id_equipo'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar"><i class="bi bi-trash"></i></button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- SECCIÓN 4: SOLICITANTES -->
      <section id="solicitantes" class="mb-5">
        <h2 class="h4 fw-bold mb-3">Directorio de Solicitantes</h2>

        <div class="row g-4">
          <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white fw-bold">Registrar Solicitante</div>
              <div class="card-body">
                <form action="procesar.php" method="POST">
                  <input type="hidden" name="accion" value="insertar_solicitante">

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Número Institucional *</label>
                    <input type="text" name="numero_institucional" class="form-control form-control-sm" maxlength="50" required>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Nombre Completo *</label>
                    <input type="text" name="nombre" class="form-control form-control-sm" maxlength="100" required>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Departamento *</label>
                    <input type="text" name="departamento" class="form-control form-control-sm" maxlength="100" required>
                  </div>

                  <div class="row g-2 mb-2">
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Teléfono</label>
                      <input type="tel" name="telefono" class="form-control form-control-sm" maxlength="50">
                    </div>
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Correo</label>
                      <input type="email" name="correo" class="form-control form-control-sm" maxlength="100">
                    </div>
                  </div>

                  <div class="mb-3 form-check">
                    <input type="checkbox" name="activo" value="1" class="form-check-input" id="solicitanteActivo" checked>
                    <label class="form-check-label small" for="solicitanteActivo">Solicitante Activo</label>
                  </div>

                  <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-person-plus me-1"></i>Guardar Solicitante
                  </button>
                </form>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white fw-bold">Solicitantes Registrados</div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                      <tr>
                        <th>ID</th>
                        <th>No. Inst.</th>
                        <th>Nombre</th>
                        <th>Departamento</th>
                        <th>Contacto</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($solicitantes)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">Sin solicitantes registrados.</td></tr>
                      <?php else: ?>
                        <?php foreach ($solicitantes as $sol): ?>
                          <tr>
                            <td><?= $sol['id_solicitante'] ?></td>
                            <td><?= htmlspecialchars($sol['numero_institucional']) ?></td>
                            <td><strong><?= htmlspecialchars($sol['nombre']) ?></strong></td>
                            <td><?= htmlspecialchars($sol['departamento']) ?></td>
                            <td>
                              <?= htmlspecialchars($sol['correo'] ?? '-') ?><br>
                              <small class="text-muted"><?= htmlspecialchars($sol['telefono'] ?? '') ?></small>
                            </td>
                            <td>
                              <form action="procesar.php" method="POST">
                                <input type="hidden" name="accion" value="toggle_solicitante">
                                <input type="hidden" name="id_solicitante" value="<?= $sol['id_solicitante'] ?>">
                                <button type="submit" class="btn btn-sm <?= $sol['activo'] ? 'btn-success' : 'btn-secondary' ?>">
                                  <?= $sol['activo'] ? 'Activo' : 'Inactivo' ?>
                                </button>
                              </form>
                            </td>
                            <td>
                              <form action="procesar.php" method="POST" onsubmit="return confirm('¿Eliminar este solicitante?');">
                                <input type="hidden" name="accion" value="eliminar_solicitante">
                                <input type="hidden" name="id_solicitante" value="<?= $sol['id_solicitante'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- SECCIÓN 5: CATEGORÍAS -->
      <section id="categorias" class="mb-5">
        <h2 class="h4 fw-bold mb-3">Categorías de Equipos</h2>

        <div class="row g-4">
          <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white fw-bold">Nueva Categoría</div>
              <div class="card-body">
                <form action="procesar.php" method="POST">
                  <input type="hidden" name="accion" value="insertar_categoria">

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Nombre de Categoría *</label>
                    <input type="text" name="nombre" class="form-control form-control-sm" maxlength="50" required>
                  </div>

                  <div class="mb-3">
                    <label class="form-label small fw-semibold">Descripción</label>
                    <textarea name="descripcion" class="form-control form-control-sm" rows="3" maxlength="100"></textarea>
                  </div>

                  <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-tag me-1"></i>Guardar Categoría
                  </button>
                </form>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white fw-bold">Categorías Registradas</div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                      <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Acciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($categorias)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">Sin categorías registradas.</td></tr>
                      <?php else: ?>
                        <?php foreach ($categorias as $cat): ?>
                          <tr>
                            <td><?= $cat['id_categoria'] ?></td>
                            <td><strong><?= htmlspecialchars($cat['nombre']) ?></strong></td>
                            <td><?= htmlspecialchars($cat['descripcion'] ?? '-') ?></td>
                            <td>
                              <form action="procesar.php" method="POST" onsubmit="return confirm('¿Eliminar esta categoría?');">
                                <input type="hidden" name="accion" value="eliminar_categoria">
                                <input type="hidden" name="id_categoria" value="<?= $cat['id_categoria'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- SECCIÓN 6: ENCARGADOS -->
      <section id="encargados" class="mb-5">
        <h2 class="h4 fw-bold mb-3">Encargados del Sistema</h2>

        <div class="row g-4">
          <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white fw-bold">Registrar Encargado</div>
              <div class="card-body">
                <form action="procesar.php" method="POST">
                  <input type="hidden" name="accion" value="insertar_encargado">

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Número de Empleado *</label>
                    <input type="text" name="numero_empleado" class="form-control form-control-sm" maxlength="50" required>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Nombre Completo *</label>
                    <input type="text" name="nombre" class="form-control form-control-sm" maxlength="100" required>
                  </div>

                  <div class="row g-2 mb-2">
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Usuario Sistema *</label>
                      <input type="text" name="usuario_sistema" class="form-control form-control-sm" maxlength="50" required>
                    </div>
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Contraseña *</label>
                      <input type="password" name="contrasena" class="form-control form-control-sm" maxlength="100" required>
                    </div>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Rol</label>
                    <select name="rol" class="form-select form-select-sm">
                      <option value="administrador" selected>Administrador</option>
                      <option value="consulta">Consulta</option>
                    </select>
                  </div>

                  <div class="mb-3 form-check">
                    <input type="checkbox" name="activo" value="1" class="form-check-input" id="encargadoActivo" checked>
                    <label class="form-check-label small" for="encargadoActivo">Encargado Activo</label>
                  </div>

                  <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-person-badge me-1"></i>Guardar Encargado
                  </button>
                </form>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm">
              <div class="card-header bg-white fw-bold">Encargados Registrados</div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                      <tr>
                        <th>ID</th>
                        <th>No. Empleado</th>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Activo</th>
                        <th>Fecha Registro</th>
                        <th>Acciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($encargados)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-3">Sin encargados registrados.</td></tr>
                      <?php else: ?>
                        <?php foreach ($encargados as $enc): ?>
                          <tr>
                            <td><?= $enc['id_encargado'] ?></td>
                            <td><?= htmlspecialchars($enc['numero_empleado']) ?></td>
                            <td><strong><?= htmlspecialchars($enc['nombre']) ?></strong></td>
                            <td><?= htmlspecialchars($enc['usuario_sistema']) ?></td>
                            <td><span class="badge bg-secondary"><?= ucfirst($enc['rol']) ?></span></td>
                            <td><?= $enc['activo'] ? 'Sí' : 'No' ?></td>
                            <td><?= date('d/m/Y', strtotime($enc['fecha_registro'])) ?></td>
                            <td>
                              <form action="procesar.php" method="POST" onsubmit="return confirm('¿Eliminar este encargado?');">
                                <input type="hidden" name="accion" value="eliminar_encargado">
                                <input type="hidden" name="id_encargado" value="<?= $enc['id_encargado'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>