<?php
# One entry, under Content Setup. Help is on the same page (guidelines §9.1).
$menuEntries = array(
	array(
		'text' => 'Playlist Swap',
		'type' => 'content',
		'page' => 'content.php',
		'wrap' => 1
	),
);

foreach ($menuEntries as $entry) {
	if ($entry['type'] != $menu) {
		continue;
	}
	$nopage = (isset($entry['wrap']) && $entry['wrap'] == 0) ? '&nopage=1' : '';
	printf("<li><a href='plugin.php?plugin=%s&page=%s%s'>%s</a></li>\n",
		$plugin, $entry['page'], $nopage, htmlspecialchars($entry['text']));
}
?>
