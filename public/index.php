<?php
session_start();
require_once __DIR__ . '/../src/Database.php'; require_once __DIR__ . '/../src/Status.php'; require_once __DIR__ . '/../src/Demande.php'; require_once __DIR__ . '/../src/DemandeRepository.php'; require_once __DIR__ . '/../src/View.php';
$configFile = __DIR__ . '/../config/config.php';
if (!file_exists($configFile)) { http_response_code(500); exit('Configuration absente : copiez config/config.example.php vers config/config.php.'); }
$repository = new DemandeRepository(Database::connection(require $configFile));
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
$filter = Status::sanitize(isset($_GET['etat']) ? $_GET['etat'] : Status::ALL); $message = ''; $errors = array(); $demande = new Demande();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], isset($_POST['csrf']) ? $_POST['csrf'] : '')) { $errors[] = 'La session a expiré. Rechargez la page puis recommencez.'; }
    elseif (isset($_POST['delete_id'])) { $repository->delete((int) $_POST['delete_id']); header('Location: index.php?etat=' . urlencode($filter) . '&message=supprime'); exit; }
    else {
        $demande = Demande::fromPost($_POST); if ($demande->demandeur === '') { $errors[] = 'Le demandeur est obligatoire.'; }
        $date = DateTime::createFromFormat('Y-m-d', $demande->dateDemande); if (!$date || $date->format('Y-m-d') !== $demande->dateDemande) { $errors[] = 'La date de demande est invalide.'; }
        if ($demande->etat === Status::ALL) { $errors[] = 'L’état est invalide.'; }
        if (!$errors) { $demande = $repository->save($demande); header('Location: index.php?etat=' . urlencode($filter) . '&id=' . $demande->id . '&message=enregistre'); exit; }
    }
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['id']) && ctype_digit($_GET['id'])) { $found = $repository->find((int) $_GET['id']); if ($found) { $demande = $found; } }
if (isset($_GET['message'])) { $message = $_GET['message'] === 'supprime' ? 'Demande supprimée.' : 'Demande enregistrée.'; }
$demandes = $repository->findAll($filter); $counts = $repository->countByStatus(); $demandeurs = $repository->distinctValues('demandeur'); $porteurs = $repository->distinctValues('porteur');
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Guichet Réseau</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/app.css" rel="stylesheet"></head>
<body><main class="guichet-app container-fluid">
  <header class="titlebar"><h1>GUICHET D’ACCOMPAGNEMENT DES DEMANDES RÉSEAU</h1><div class="title-actions"><a class="btn btn-design-secondary btn-sm" href="parametrage_compte_rendu.php"><span class="button-icon">⚙</span>Paramétrage compte-rendu</a><a class="btn btn-design-primary btn-sm" href="?etat=<?= urlencode($filter) ?>"><span class="button-icon">+</span>Nouveau</a></div></header>
  <?php if ($errors): ?><div class="compact-alert alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= View::e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post" class="request-form"><input type="hidden" name="csrf" value="<?= View::e($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= $demande->id ? $demande->id : '' ?>">
    <div class="row align-items-center gx-3 gy-1 form-topline">
      <div class="col-12 col-md-4 d-flex align-items-center"><label for="demandeur">Demandeur&nbsp;:</label><input class="form-control form-control-sm" id="demandeur" name="demandeur" list="liste-demandeurs" value="<?= View::e($demande->demandeur) ?>" required><datalist id="liste-demandeurs"><?php foreach ($demandeurs as $value): ?><option value="<?= View::e($value) ?>"><?php endforeach; ?></datalist></div>
      <div class="col-12 col-md-2 d-flex align-items-center"><label for="date_demande">Date demande&nbsp;:</label><input class="form-control form-control-sm" type="date" id="date_demande" name="date_demande" value="<?= View::e($demande->dateDemande) ?>" required></div>
      <div class="col-12 col-md-4 d-flex align-items-center"><label for="porteur">Porteur&nbsp;:</label><input class="form-control form-control-sm" id="porteur" name="porteur" list="liste-porteurs" value="<?= View::e($demande->porteur) ?>"><datalist id="liste-porteurs"><?php foreach ($porteurs as $value): ?><option value="<?= View::e($value) ?>"><?php endforeach; ?></datalist></div>
      <div class="col-12 col-md-2 d-flex align-items-center"><label for="etat">État&nbsp;:</label><select class="form-select form-select-sm" id="etat" name="etat"><?php foreach (Status::choices() as $etat): ?><option value="<?= View::e($etat) ?>" <?= $demande->etat === $etat ? 'selected' : '' ?>><?= View::e($etat) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="input-band"><label for="sujet">Sujet&nbsp;:</label><textarea class="form-control form-control-sm" id="sujet" name="sujet"><?= View::e($demande->sujet) ?></textarea></div>
    <div class="input-band"><label for="actions">Actions&nbsp;:</label><textarea class="form-control form-control-sm" id="actions" name="actions"><?= View::e($demande->actions) ?></textarea></div>
    <div class="toolbar"><div class="filter-group"><span>Demandes existantes</span><nav class="status-tabs" aria-label="Filtrer les demandes"><?php $tabOrder = array('En cours', 'À lancer', 'En attente', 'Bloqué', 'Clos'); foreach ($tabOrder as $etat): ?><a class="<?= $filter === $etat ? 'active' : '' ?>" href="?etat=<?= urlencode($etat) ?>"><?= View::e($etat) ?> <small><?= $counts[$etat] ?></small></a><?php endforeach; ?><a class="<?= $filter === Status::ALL ? 'active' : '' ?>" href="?etat=tous">Toutes <small><?= array_sum($counts) ?></small></a></nav></div><div class="button-group"><a class="btn btn-design-secondary btn-sm" target="_blank" href="export_outlook.php"><span class="button-icon">✉</span>Composer dans Outlook Classic</a><button class="btn btn-design-primary btn-sm" type="submit"><span class="button-icon">▣</span>Enregistrer</button><?php if ($demande->id): ?><button class="btn btn-outline-danger btn-sm" type="submit" name="delete_id" value="<?= $demande->id ?>" onclick="return confirm('Supprimer cette demande ?')">Supprimer</button><?php endif; ?></div></div>
  </form>
  <div class="table-responsive requests-table"><table class="table table-sm table-hover mb-0"><thead><tr><th>Demandeur</th><th>Date demande</th><th>Sujets</th><th>Porteur</th><th>État</th></tr></thead><tbody>
  <?php foreach ($demandes as $item): ?><tr class="request-row <?= $item->id === $demande->id ? 'active' : '' ?>" onclick="window.location='?etat=<?= urlencode($filter) ?>&id=<?= $item->id ?>'"><td><?= View::e($item->demandeur) ?></td><td class="text-nowrap mono-date"><?= View::e(View::dateFr($item->dateDemande)) ?></td><td><?= View::e(View::firstLine($item->sujet)) ?></td><td><?= View::e($item->porteur) ?></td><td><span class="status-badge status-<?= strtolower(str_replace(array(' ', 'é', 'À', 'é'), array('-', 'e', 'a', 'e'), $item->etat)) ?>"><i></i><?= View::e($item->etat) ?></span></td></tr><?php endforeach; ?>
  <?php if (!$demandes): ?><tr><td colspan="5" class="text-center text-secondary py-2">Aucune demande dans cet état.</td></tr><?php endif; ?></tbody></table></div>
</main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
