<?php
	
// 	STOP! DO NOT MODIFY THIS FILE!
//	If you wish to customize the output, you can safely do so by COPYING this file
//	into a new folder called 'gigpress-templates' in your 'wp-content' directory
//	and then making your changes there. When in place, that file will load in place of this one.

// This template displays prior to shows in our shows listing that are part of a tour.
// If several shows eblonging to the same tour are displayed in sequence,
// this template only displays before the first show.
// By default, all shows within a tour have the 'gigpress-tour' class applied to their row as well
// (so that you can visually group them).

?>

<?php
// A tour labels a section in its own row group. Only the column names belong in header cells.
$section_label = !empty($visitor) && !empty($gigpress_bundled_layout);
?>
<tbody>
	<tr>
		<?php if ($section_label) : ?>
			<td colspan="<?php echo (int) $cols; ?>" class="gigpress-heading"><strong>
		<?php else : ?>
			<th colspan="<?php echo (int) $cols; ?>" class="gigpress-heading">
		<?php endif; ?>
		<?php if (!empty($gpo['tour_label'])) echo wptexturize($gpo['tour_label']) . ': '; echo $showdata['tour']; ?>
		<?php if ($section_label) : ?>
			</strong></td>
		<?php else : ?>
			</th>
		<?php endif; ?>
	</tr>
</tbody>
