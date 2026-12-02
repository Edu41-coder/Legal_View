<?php use App\Core\View; ?>
<form class="row g-2 mb-3" method="get" action="<?= View::e(View::url($path)) ?>">
    <div class="col">
        <input class="form-control" type="search" name="q" value="<?= View::e($search) ?>" maxlength="100"
               placeholder="Buscar" aria-label="Buscar">
    </div>
    <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Buscar</button></div>
</form>
