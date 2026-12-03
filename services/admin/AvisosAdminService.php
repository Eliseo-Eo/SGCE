<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceAvisosAdminPreparar(PDO $Pdo, array $UserSession): array {
    $PaginaAvisos = SgcePaginaActual('PagAvisos');
    $Redirigir = static function (int $Pagina = 1): void {
        $Url = 'AvisosAdmin.php' . ($Pagina > 1 ? '?PagAvisos=' . $Pagina : '');
        header('Location: ' . $Url, true, 303);
        exit;
    };

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        RequerirCsrfPost();

        $Crear = isset($_POST['CrearAviso']);
        $Editar = isset($_POST['EditarAviso']);
        if ($Crear || $Editar) {
            $Titulo = is_string($_POST['Titulo'] ?? null) ? trim($_POST['Titulo']) : '';
            $Mensaje = is_string($_POST['Mensaje'] ?? null) ? str_replace(["\r\n", "\r"], "\n", $_POST['Mensaje']) : '';
            $Publico = is_string($_POST['Publico'] ?? null) ? strtoupper(trim($_POST['Publico'])) : '';
            $Publico = in_array($Publico, ['TODOS', 'MAESTROS', 'PADRES'], true) ? $Publico : 'TODOS';

            if (!preg_match('/\A.{1,160}\z/u', $Titulo) || trim($Mensaje) === '') {
                $_SESSION['Mensaje'] = 'Escribe un título de hasta 160 caracteres y completa el mensaje.';
                $_SESSION['MensajeTipo'] = 'danger';
                $Redirigir($PaginaAvisos);
            }
        }

        if ($Crear) {
            try {
                $Stmt = $Pdo->prepare('INSERT INTO Avisos (Titulo, Mensaje, Publico, Activo) VALUES (?, ?, ?, 1)');
                $Stmt->execute([$Titulo, $Mensaje, $Publico]);

                RegistrarBitacora($Pdo, $UserSession, 'CREAR_AVISO', 'Avisos', $Pdo->lastInsertId(), 'AVISO PUBLICADO PARA ' . $Publico);

                $_SESSION['Mensaje'] = 'Aviso publicado correctamente.';
                $_SESSION['MensajeTipo'] = 'success';
            } catch (Exception $E) {
                $_SESSION['Mensaje'] = 'Error al publicar el aviso.';
                $_SESSION['MensajeTipo'] = 'danger';
            }

            $Redirigir();
        }

        if ($Editar) {
            $Id = filter_var($_POST['AvisoId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($Id === false) {
                $_SESSION['Mensaje'] = 'Datos inválidos para editar el aviso.';
                $_SESSION['MensajeTipo'] = 'danger';
                $Redirigir($PaginaAvisos);
            }

            try {
                $Stmt = $Pdo->prepare('UPDATE Avisos SET Titulo = ?, Mensaje = ?, Publico = ? WHERE Id = ?');
                $Stmt->execute([$Titulo, $Mensaje, $Publico, $Id]);

                if ($Stmt->rowCount() === 0) {
                    $Existe = $Pdo->prepare('SELECT 1 FROM Avisos WHERE Id = ?');
                    $Existe->execute([$Id]);
                    if (!$Existe->fetchColumn()) {
                        $_SESSION['Mensaje'] = 'El aviso ya no existe.';
                        $_SESSION['MensajeTipo'] = 'warning';
                        $Redirigir($PaginaAvisos);
                    }
                }

                RegistrarBitacora($Pdo, $UserSession, 'EDITAR_AVISO', 'Avisos', $Id, 'AVISO ACTUALIZADO');

                $_SESSION['Mensaje'] = 'Aviso actualizado correctamente.';
                $_SESSION['MensajeTipo'] = 'success';
            } catch (Exception $E) {
                $_SESSION['Mensaje'] = 'Error al actualizar el aviso.';
                $_SESSION['MensajeTipo'] = 'danger';
            }

            $Redirigir($PaginaAvisos);
        }

        if (isset($_POST['EliminarAviso'])) {
            $Id = filter_var($_POST['EliminarAviso'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($Id === false) {
                $_SESSION['Mensaje'] = 'Datos inválidos para eliminar el aviso.';
                $_SESSION['MensajeTipo'] = 'danger';
                $Redirigir($PaginaAvisos);
            }

            try {
                $Stmt = $Pdo->prepare('DELETE FROM Avisos WHERE Id = ?');
                $Stmt->execute([$Id]);
                if ($Stmt->rowCount() > 0) {
                    RegistrarBitacora($Pdo, $UserSession, 'ELIMINAR_AVISO', 'Avisos', $Id, 'AVISO ELIMINADO');
                    $_SESSION['Mensaje'] = 'Aviso eliminado correctamente.';
                    $_SESSION['MensajeTipo'] = 'success';
                } else {
                    $_SESSION['Mensaje'] = 'El aviso ya no existe.';
                    $_SESSION['MensajeTipo'] = 'warning';
                }
            } catch (Exception $E) {
                $_SESSION['Mensaje'] = 'Error al eliminar el aviso.';
                $_SESSION['MensajeTipo'] = 'danger';
            }

            $Redirigir($PaginaAvisos);
        }
    }

    $PorPaginaAvisos = SGCE_FILAS_POR_PAGINA_ADMIN;
    $TotalAvisos = (int)$Pdo->query('SELECT COUNT(*) FROM Avisos')->fetchColumn();
    $UltimaPagina = max(1, (int)ceil($TotalAvisos / $PorPaginaAvisos));
    if ($PaginaAvisos > $UltimaPagina) {
        $Redirigir($UltimaPagina);
    }
    [$OffsetAvisos, $LimitAvisos] = SgceLimitOffset($PaginaAvisos, $PorPaginaAvisos);

    $StmtAvisos = $Pdo->prepare("
        SELECT Id, Titulo, Mensaje, Publico, FechaCreacion
        FROM Avisos
        ORDER BY FechaCreacion DESC, Id DESC
        LIMIT :Limit OFFSET :Offset
    ");
    $StmtAvisos->bindValue(':Limit', $LimitAvisos, PDO::PARAM_INT);
    $StmtAvisos->bindValue(':Offset', $OffsetAvisos, PDO::PARAM_INT);
    $StmtAvisos->execute();
    $Avisos = $StmtAvisos->fetchAll();

    return compact('PaginaAvisos', 'PorPaginaAvisos', 'TotalAvisos', 'Avisos');
}
