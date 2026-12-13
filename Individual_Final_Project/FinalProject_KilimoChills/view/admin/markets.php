<?php
// The cities and markets used in every dropdown
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/LocationController.php";

require_staff();

$controller = new LocationController();
$cities = $controller->getCities(false);
$markets = $controller->getMarkets(false);
$edit = isset($_GET['edit_id']) ? $controller->getMarketById($_GET['edit_id']) : null;

$pageTitle = "Cities & markets";
$adminPage = "markets";
require_once __DIR__ . "/../layout/admin_header.php";
?>

<h1>Cities &amp; markets</h1>
<p class="lead">The places customers can choose from. Hidden cities and markets stay on old records but no longer appear in dropdowns.</p>

<div class="grid-2 mb-3" style="align-items:start;">
    <div class="card">
        <h2 class="section-title"><?php echo $edit ? 'Edit ' . e($edit['market_name']) : 'Add a market'; ?></h2>
        <form action="../../actions/save_market_action.php" method="POST" data-validate novalidate>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="do" value="save_market">
            <?php if ($edit): ?><input type="hidden" name="market_id" value="<?php echo (int)$edit['market_id']; ?>"><?php endif; ?>
            <div class="form-group">
                <label for="city_id">City / town</label>
                <select id="city_id" name="city_id" required>
                    <option value="">Choose a city</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?php echo (int)$c['city_id']; ?>" <?php echo $edit && (int)$edit['city_id'] === (int)$c['city_id'] ? 'selected' : ''; ?>><?php echo e($c['city_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="field-error" data-for="city_id"></div>
            </div>
            <div class="form-group">
                <label for="market_name">Market name</label>
                <input type="text" id="market_name" name="market_name" required maxlength="100" value="<?php echo e($edit['market_name'] ?? ''); ?>" placeholder="e.g. Toi Market">
                <div class="field-error" data-for="market_name"></div>
            </div>
            <?php if ($edit): ?>
                <div class="form-group"><label class="checkbox-line"><input type="checkbox" name="is_active" value="1" <?php echo $edit['is_active'] ? 'checked' : ''; ?>> Show in dropdowns</label></div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><?php echo $edit ? 'Save market' : 'Add market'; ?></button>
            <?php if ($edit): ?><a href="markets.php" class="btn btn-outline">Cancel</a><?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2 class="section-title">Cities</h2>
        <table class="table mb-2">
            <tbody>
                <?php foreach ($cities as $c): ?>
                    <tr>
                        <td><strong><?php echo e($c['city_name']); ?></strong></td>
                        <td><?php echo $c['is_active'] ? '<span class="badge badge-active">Shown</span>' : '<span class="badge badge-muted">Hidden</span>'; ?></td>
                        <td class="num">
                            <form action="../../actions/save_market_action.php" method="POST" class="inline-form">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="do" value="toggle_city">
                                <input type="hidden" name="city_id" value="<?php echo (int)$c['city_id']; ?>">
                                <input type="hidden" name="active" value="<?php echo $c['is_active'] ? '' : '1'; ?>">
                                <button type="submit" class="btn btn-outline btn-sm"><?php echo $c['is_active'] ? 'Hide' : 'Show'; ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <form action="../../actions/save_market_action.php" method="POST" class="flex-between" data-validate novalidate>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="do" value="add_city">
            <input type="text" name="city_name" required maxlength="50" placeholder="New city or town, e.g. Eldoret" style="flex:1;">
            <button type="submit" class="btn btn-primary btn-sm">Add city</button>
        </form>
    </div>
</div>

<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Market</th><th>City</th><th>Units</th><th>Status</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($markets as $m): ?>
                <tr>
                    <td><strong><?php echo e($m['market_name']); ?></strong></td>
                    <td><?php echo e($m['city_name']); ?></td>
                    <td><?php echo (int)$m['unit_count']; ?></td>
                    <td><?php echo $m['is_active'] ? '<span class="badge badge-active">Shown</span>' : '<span class="badge badge-muted">Hidden</span>'; ?></td>
                    <td class="num"><a href="markets.php?edit_id=<?php echo (int)$m['market_id']; ?>" class="btn btn-outline btn-sm">Edit</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
