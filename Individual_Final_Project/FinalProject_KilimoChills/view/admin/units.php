<?php
// Cold storage units and how full they are
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controller/BookingController.php";
require_once __DIR__ . "/../../controller/LocationController.php";

require_staff();

$controller = new BookingController();
$units = $controller->getAllUnits();
$edit = isset($_GET['edit_id']) ? $controller->getUnitById($_GET['edit_id']) : null;
$marketsByCity = (new LocationController())->getMarketsByCity();

$pageTitle = "Units & occupancy";
$adminPage = "units";
require_once __DIR__ . "/../layout/admin_header.php";

// Current value when editing a unit
function unit_val($edit, $key, $default = '') { return $edit ? ($edit[$key] ?? $default) : $default; }
?>

<div class="flex-between">
    <div>
        <h1>Units &amp; occupancy</h1>
        <p class="lead">Every deployed unit, how full it is today, and its storage price. "Units deployed" on the homepage counts active and maintenance units.</p>
    </div>
    <a href="../../actions/export_csv_action.php?type=units" class="btn btn-outline btn-sm">Export CSV</a>
</div>

<div class="table-wrap mb-3">
    <table class="table">
        <thead><tr><th>Unit</th><th>Status</th><th>Capacity</th><th>In use today</th><th>Occupancy</th><th class="num">Price / crate / day</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($units as $u): $pct = $u['capacity_crates'] > 0 ? round($u['crates_in_use'] / $u['capacity_crates'] * 100) : 0; ?>
                <tr>
                    <td><strong><?php echo e($u['unit_name']); ?></strong><br><span class="note-small"><?php echo e($u['market_name'] . ', ' . $u['city']); ?><?php echo $u['location_note'] ? ' &middot; ' . e($u['location_note']) : ''; ?></span></td>
                    <td><span class="badge badge-<?php echo e($u['unit_status']); ?>"><?php echo e(ucfirst($u['unit_status'])); ?></span></td>
                    <td><?php echo (int)$u['capacity_crates']; ?> crates</td>
                    <td><?php echo (int)$u['crates_in_use']; ?> crates &middot; <?php echo (int)$u['vendors_now']; ?> vendor(s)</td>
                    <td style="min-width:140px;"><div class="bar"><i class="<?php echo $pct >= 90 ? 'full' : ($pct >= 70 ? 'warn' : ''); ?>" style="width:<?php echo $pct; ?>%"></i></div><span class="note-small"><?php echo $pct; ?>%</span></td>
                    <td class="num"><?php echo money($u['price_per_crate_day']); ?></td>
                    <td class="num">
                        <a href="units.php?edit_id=<?php echo (int)$u['unit_id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                        <?php if ($u['unit_status'] !== 'retired'): ?>
                            <form action="../../actions/delete_unit_action.php" method="POST" class="inline-form" onsubmit="return confirm('Remove this unit? If it already has bookings it will be retired instead, so its records stay.');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="unit_id" value="<?php echo (int)$u['unit_id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h2 class="section-title"><?php echo $edit ? 'Edit ' . e($edit['unit_name']) : 'Add a unit'; ?></h2>
    <form action="../../actions/save_unit_action.php" method="POST" data-validate novalidate>
        <?php echo csrf_field(); ?>
        <?php if ($edit): ?><input type="hidden" name="unit_id" value="<?php echo (int)$edit['unit_id']; ?>"><?php endif; ?>
        <div class="form-row-3">
            <div class="form-group"><label for="unit_name">Unit name</label><input type="text" id="unit_name" name="unit_name" required maxlength="100" value="<?php echo e(unit_val($edit, 'unit_name')); ?>" placeholder="e.g. Unit 2"><div class="field-error" data-for="unit_name"></div></div>
            <div class="form-group" style="grid-column: span 2;"><label for="market_id">Market <span class="hint">(add new markets in <a href="markets.php">Cities &amp; markets</a>)</span></label>
                <select id="market_id" name="market_id" required>
                    <option value="">Choose the market</option>
                    <?php foreach ($marketsByCity as $cityName => $markets): ?>
                        <optgroup label="<?php echo e($cityName); ?>">
                            <?php foreach ($markets as $m): ?>
                                <option value="<?php echo (int)$m['market_id']; ?>" <?php echo (int)unit_val($edit, 'market_id') === (int)$m['market_id'] ? 'selected' : ''; ?>><?php echo e($m['market_name']); ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
                <div class="field-error" data-for="market_id"></div></div>
        </div>
        <div class="form-row-3">
            <div class="form-group"><label for="capacity_crates">Capacity (crates)</label><input type="number" id="capacity_crates" name="capacity_crates" required min="1" value="<?php echo e(unit_val($edit, 'capacity_crates')); ?>"><div class="field-error" data-for="capacity_crates"></div></div>
            <div class="form-group"><label for="price_per_crate_day">Price per crate per day (KES)</label><input type="number" id="price_per_crate_day" name="price_per_crate_day" required min="1" step="0.01" value="<?php echo e(unit_val($edit, 'price_per_crate_day')); ?>"><div class="field-error" data-for="price_per_crate_day"></div></div>
            <div class="form-group"><label for="unit_status">Status</label>
                <select id="unit_status" name="unit_status">
                    <?php foreach (['active' => 'Active (taking bookings)', 'maintenance' => 'Maintenance', 'planned' => 'Planned', 'retired' => 'Retired (no longer used)'] as $v => $l): ?>
                        <option value="<?php echo $v; ?>" <?php echo unit_val($edit, 'unit_status', 'active') === $v ? 'selected' : ''; ?>><?php echo $l; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group"><label for="location_note">Where to find it in the market <span class="hint">(optional, shown to vendors, e.g. "Next to Gate B, behind the bus stage")</span></label><input type="text" id="location_note" name="location_note" maxlength="150" value="<?php echo e(unit_val($edit, 'location_note')); ?>"></div>
        <div class="form-group" style="max-width:260px;"><label for="launched_on">Launched on <span class="hint">(optional)</span></label><input type="date" id="launched_on" name="launched_on" value="<?php echo e(unit_val($edit, 'launched_on')); ?>"></div>
        <button type="submit" class="btn btn-primary"><?php echo $edit ? 'Save unit' : 'Add unit'; ?></button>
        <?php if ($edit): ?><a href="units.php" class="btn btn-outline">Cancel</a><?php endif; ?>
    </form>
</div>

<?php require_once __DIR__ . "/../layout/admin_footer.php"; ?>
