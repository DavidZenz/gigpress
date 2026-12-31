<?php
/** Native inputs and server-rendered overlap choices work with or without JavaScript. */
function gigpress_sale_fields(array $state, array $errors, array $preview): void {
	$selected = $state['gp_sale_zone'] ?? 'performance';
	$zones = array('performance' => __('Use performance timezone', 'gigpress')) + gigpress_announcement_zones();
	if (isset($state['gp_sale_copy'])) {
		?>
		<tr><th scope="row"><label for="gp_sale_copy"><?php esc_html_e('Copy ticket details', 'gigpress'); ?></label></th>
			<td><select id="gp_sale_copy" name="gp_sale_copy" class="gp-timezone" aria-describedby="gp-sale-copy-help">
				<?php gigpress_entry_options(array('omit' => __('Leave out sale times, ticket links and phone', 'gigpress'),
					'keep' => __('Keep sale times, ticket links and phone', 'gigpress')), $state['gp_sale_copy']); ?>
			</select>
			<p class="description" id="gp-sale-copy-help"><?php esc_html_e('The original ticket details below are for review. Choose Keep to save them in this draft.', 'gigpress'); ?></p></td></tr>
		<?php
	}
	?>
	<tr><th scope="row"><label for="gp_sale_zone"><?php esc_html_e('Ticket sale timezone', 'gigpress'); ?></label></th>
		<td><select id="gp_sale_zone" name="gp_sale_zone" class="gp-timezone" <?php gigpress_entry_error_attributes('gp_sale_zone', $errors, 'gp-sale-help'); ?>>
			<?php gigpress_entry_options($zones, $selected); ?>
		</select>
		<p class="description" id="gp-sale-help"><?php esc_html_e('Leave all times blank for immediate availability. Presale and general sale use the same zone. Saved sale times stay fixed when a show moves.', 'gigpress'); ?></p>
		<?php gigpress_entry_field_error('gp_sale_zone', $errors); ?></td></tr>
	<tr><th scope="row"><label for="gp_presale_url"><?php esc_html_e('Presale URL', 'gigpress'); ?></label></th>
		<td><input type="url" id="gp_presale_url" name="gp_presale_url" maxlength="255"
			value="<?php echo esc_attr($state['gp_presale_url'] ?? ''); ?>" <?php gigpress_entry_error_attributes('gp_presale_url', $errors, 'gp-presale-help'); ?> />
		<p class="description" id="gp-presale-help"><?php esc_html_e('Optional. Use the provider’s link without access codes. Leave the presale close blank to switch automatically at the general opening. An earlier close creates a gap.', 'gigpress'); ?></p>
		<?php gigpress_entry_field_error('gp_presale_url', $errors); ?></td></tr>
	<?php foreach (array('gp_sale_pre' => __('Presale opens', 'gigpress'), 'gp_sale_until' => __('Presale closes', 'gigpress'),
		'gp_sale_start' => __('General sale opens', 'gigpress'), 'gp_sale_end' => __('General sale closes', 'gigpress')) as $field => $label) : ?>
		<tr><th scope="row"><label for="<?php echo esc_attr($field); ?>"><?php echo esc_html($label); ?></label></th>
		<td><input type="datetime-local" id="<?php echo esc_attr($field); ?>" name="<?php echo esc_attr($field); ?>"
			value="<?php echo esc_attr($state[$field] ?? ''); ?>" <?php gigpress_entry_error_attributes($field, $errors, 'gp-sale-help'); ?> />
		<?php gigpress_entry_field_error($field, $errors); ?>
		<?php if (!empty($preview['choices'][$field])) : ?>
			<fieldset><legend><?php echo esc_html($label); ?> — <?php esc_html_e('Choose the occurrence', 'gigpress'); ?></legend>
			<?php foreach ($preview['choices'][$field] as $at => $choice) : ?>
				<label class="gp-sale-occurrence"><input type="radio" name="<?php echo esc_attr($field . '_at'); ?>"
					value="<?php echo esc_attr($at); ?>" <?php checked($state[$field . '_at'] ?? '', (string) $at); ?> />
					<?php echo esc_html(gigpress_announcement_label($choice)); ?></label>
			<?php endforeach; ?>
			</fieldset>
		<?php endif; ?>
		</td></tr>
	<?php endforeach; ?>
	<tr><th scope="row"><?php esc_html_e('Ticket timing', 'gigpress'); ?></th>
		<td><p class="description"><?php esc_html_e('The ticket URL and phone are for general sale. Use Preview time above to check the private timeline, local times and UTC before saving.', 'gigpress'); ?></p>
		<p class="gp-sale-preview" role="status"><?php echo esc_html($preview['sale_text'] ?? ''); ?></p></td></tr>
	<?php
}

/**
 * Render only inside a verified entry preview. There is no public preview URL.
 * Show the proposed published behavior even for a draft, without publishing it.
 */
function gigpress_ticket_timeline(array $raw, array $fields): void {
	$sale = gigpress_sale_decode($fields['show_sale_window'] ?? '');
	if (!$sale) return;
	$show = (object) ($fields + array('show_publication' => 'published', 'show_status' => $raw['show_status'] ?? 'active'));
	$points = array();
	if (isset($sale['pre'])) {
		$points[$sale['pre'] - 1] = __('Before presale', 'gigpress');
		$points[$sale['pre']] = __('Presale', 'gigpress');
		if (isset($sale['until']) && $sale['until'] < $sale['start']) $points[$sale['until']] = __('Between sales', 'gigpress');
	} elseif (isset($sale['start'])) {
		$points[$sale['start'] - 1] = __('Before opening', 'gigpress');
	}
	$points[$sale['start'] ?? ($sale['end'] - 1)] = __('General sale', 'gigpress');
	if (isset($sale['end'])) $points[$sale['end']] = __('After closing', 'gigpress');
	?>
	<tr class="gp-ticket-timeline"><th scope="row"><?php esc_html_e('Private ticket preview', 'gigpress'); ?></th>
	<td>
		<p><?php esc_html_e('Open a stage to check what visitors would see if this show were published. Preview again after editing.', 'gigpress'); ?></p>
		<?php foreach ($points as $at => $title) :
			$state = gigpress_sale_state($show, $at);
			$url = match ($state) {
				'presale' => $fields['show_presale_url'],
				'open' => trim($raw['show_tix_url'] ?? ''),
				default => '',
			};
			$local = gigpress_sale_local($at, $sale['zone']);
			?>
			<details data-stage="<?php echo esc_attr($state); ?>">
				<summary><?php echo esc_html($title); ?></summary>
				<p><?php echo esc_html($local->format('Y-m-d H:i:s') . ' ' . $sale['zone'] . ' (UTC' . $local->format('P') . ') · ' . gmdate('Y-m-d H:i:s', $at) . ' UTC'); ?></p>
				<?php if (gigpress_presale_url_valid($url)) : ?>
					<a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($url); ?></a>
				<?php else : ?>
					<p><?php esc_html_e('No ticket link available.', 'gigpress'); ?></p>
				<?php endif; ?>
				<?php if ($state === 'open' && !empty($raw['show_tix_phone'])) : ?><p><?php echo esc_html($raw['show_tix_phone']); ?></p><?php endif; ?>
			</details>
		<?php endforeach; ?>
	</td></tr>
	<?php
}
