<?php
/* Read-only dashboard. Uses existing SQLite tables; no schema migration. */
if (!isset($initok) || !$authstatus) { exit; }
function dashboard_count($dbh, $table) {
    // Only hard-coded table names below are passed to this helper.
    try { return (int) $dbh->query("SELECT COUNT(*) FROM " . $table)->fetchColumn(); }
    catch (Exception $e) { error_log("ITDB dashboard count failed: " . $table); return null; }
}
$metrics = array(
    array('Hardware', 'items', 'listitems', 'edititem'),
    array('Software', 'software', 'listsoftware', 'editsoftware'),
    array('Locations', 'locations', 'listlocations', 'editlocation'),
    array('Racks', 'racks', 'listracks', 'editrack'),
    array('Contracts', 'contracts', 'listcontracts', 'editcontract'),
    array('Invoices', 'invoices', 'listinvoices', 'editinvoice')
);
$counts = array();
foreach ($metrics as $metric) { $counts[$metric[1]] = dashboard_count($dbh, $metric[1]); }
$base = htmlspecialchars($scriptname, ENT_QUOTES, 'UTF-8');
?>
<section class="itdb-dashboard" aria-label="Inventory dashboard">
  <header class="itdb-dashboard-hero">
    <div><p class="itdb-eyebrow">IT ASSET MANAGEMENT</p><h1><?php te("Dashboard"); ?></h1>
    <p>Inventory, locations, and asset administration in one place.</p></div>
    <a class="itdb-primary-action" href="<?php echo $base; ?>?action=edititem&amp;id=new">+ Add hardware</a>
  </header>
  <form class="itdb-quicksearch" action="<?php echo $base; ?>" method="get">
    <input type="hidden" name="action" value="listitems">
    <label for="itdb-dashboard-search">Find inventory</label>
    <div class="itdb-search-row">
      <input id="itdb-dashboard-search" type="search" placeholder="Open the hardware inventory to search by asset, serial or DNS name" readonly aria-describedby="itdb-search-help">
      <a class="itdb-secondary-action" href="<?php echo $base; ?>?action=listitems">Search hardware</a>
    </div>
    <small id="itdb-search-help">Search is handled by the existing inventory table. No search query is submitted from this dashboard.</small>
  </form>
  <div class="itdb-metric-grid">
    <?php foreach ($metrics as $metric): ?>
      <article class="itdb-metric">
        <p><?php echo htmlspecialchars($metric[0], ENT_QUOTES, 'UTF-8'); ?></p>
        <strong><?php echo $counts[$metric[1]] === null ? '—' : number_format($counts[$metric[1]]); ?></strong>
        <div class="itdb-metric-actions">
          <a href="<?php echo $base; ?>?action=<?php echo $metric[2]; ?>">View all</a>
          <a href="<?php echo $base; ?>?action=<?php echo $metric[3]; ?>&amp;id=new">Add new</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <h2>Tools &amp; administration</h2>
  <div class="itdb-tool-grid">
    <?php
    $tools = array(
      array('Reports', 'View inventory reporting', 'reports'),
      array('Tree explorer', 'Browse relationships and categories', 'browse'),
      array('Labels', 'Print inventory labels', 'printlabels'),
      array('VLANs', 'View network VLAN records', 'listvlans'),
      array('Users', 'Manage application users', 'listusers'),
      array('Settings', 'Configure ITDB', 'settings')
    );
    foreach ($tools as $tool): ?>
    <a class="itdb-tool" href="<?php echo $base; ?>?action=<?php echo $tool[2]; ?>">
      <strong><?php echo htmlspecialchars($tool[0], ENT_QUOTES, 'UTF-8'); ?></strong>
      <span><?php echo htmlspecialchars($tool[1], ENT_QUOTES, 'UTF-8'); ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>
