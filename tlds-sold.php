<?php
/**
 * TLD Sales Report
 *
 * A WHMCS report showing:
 * 1. Number of domains sold per TLD (descending by count)
 * 2. TLDs with pricing configured but no domains sold
 *
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use Illuminate\Database\Capsule\Manager as Capsule;

$reportdata["title"] = "TLD Sales Report";
$reportdata["description"] = "Shows the number of domains sold per TLD and lists TLDs with pricing configured but no sales.";

// ── Section 1: Sold TLDs ──────────────────────────────────────────────

$reportdata["headertext"] = "<h2>Domains Sold by TLD</h2>
<p>Active, pending, and transferred domain counts grouped by TLD. Expired and cancelled domains are excluded.</p>";

$reportdata["tableheadings"] = [
    "TLD",
    "Domains Sold",
];

// Count domains per TLD, excluding cancelled/expired/fraud
$soldResults = Capsule::table('tbldomains')
    ->select(Capsule::raw("LOWER(SUBSTRING(domain, LOCATE('.', domain))) AS tld"))
    ->selectRaw('COUNT(*) AS total')
    ->whereIn('status', ['Active', 'Pending', 'Pending Transfer'])
    ->groupBy('tld')
    ->orderByDesc('total')
    ->get();

$totalDomains = 0;
$soldTlds = [];

foreach ($soldResults as $row) {
    $soldTlds[] = $row->tld;
    $totalDomains += (int) $row->total;

    $reportdata["tablevalues"][] = [
        $row->tld,
        (int) $row->total,
    ];
}

// ── Section 2: Configured but Unsold TLDs ─────────────────────────────

// All configured TLDs from domain pricing
$configuredTlds = Capsule::table('tbldomainpricing')
    ->select(Capsule::raw('LOWER(extension) AS tld'))
    ->distinct()
    ->orderBy('tld')
    ->pluck('tld')
    ->toArray();

$unsoldTlds = array_values(array_diff($configuredTlds, $soldTlds));

// Summary
$soldCount = count($soldTlds);
$unsoldCount = count($unsoldTlds);
$configuredCount = $soldCount + $unsoldCount;

$summaryHtml = '<hr style="margin: 30px 0;">';
$summaryHtml .= '<h2>Summary</h2>';
$summaryHtml .= '<table class="table table-condensed" style="max-width: 400px;">';
$summaryHtml .= "<tr><td><strong>Total Domains Registered</strong></td><td>{$totalDomains}</td></tr>";
$summaryHtml .= "<tr><td><strong>TLDs with Sales</strong></td><td>{$soldCount}</td></tr>";
$summaryHtml .= "<tr><td><strong>TLDs Configured (Total)</strong></td><td>{$configuredCount}</td></tr>";
$summaryHtml .= "<tr><td><strong>TLDs with No Sales</strong></td><td>{$unsoldCount}</td></tr>";
$summaryHtml .= '</table>';

// Unsold TLDs list
$summaryHtml .= '<hr style="margin: 30px 0;">';
$summaryHtml .= '<h2>Configured TLDs with No Sales</h2>';
$summaryHtml .= '<p>These TLDs have pricing set up in WHMCS but no domains have been sold.</p>';

if ($unsoldCount > 0) {
    $summaryHtml .= '<div style="column-count: 3; column-gap: 30px; max-width: 600px;">';
    $summaryHtml .= '<ul style="margin: 0; padding-left: 20px;">';
    foreach ($unsoldTlds as $tld) {
        $summaryHtml .= '<li>' . htmlspecialchars($tld) . '</li>';
    }
    $summaryHtml .= '</ul>';
    $summaryHtml .= '</div>';
} else {
    $summaryHtml .= '<p><em>Every configured TLD has at least one domain sold. Nice one!</em></p>';
}

$reportdata["footertext"] = $summaryHtml;
