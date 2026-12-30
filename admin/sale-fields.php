<?php
/** Native inputs and server-rendered overlap choices work with or without JavaScript. */
function gigpress_sale_fields(array $state, array $errors, array $preview): void {
	$selected = $state['gp_sale_zone'] ?? 'performance';
	$zones = array('performance' => __('Use performance timezone', 'gigpress')) + gigpress_announcement_zones();
	if (isset($state['gp_sale_copy'])) {
		?>
		<tr><th scope="row"><label for="gp_sale_copy"><?php esc_html_e('Copy ticket details', 'gigpress'); ?></label></th>
			<td><select id="gp_sale_copy" name="gp_sale_copy" class="gp-timezone" aria-describedby="gp-sale-copy-help">
				<?php gigpress_entry_options(array('omit' => __('Leave out sale times, URL and phone', 'gigpress'),
					'keep' => __('Keep sale times, URL and phone', 'gigpress')), $state['gp_sale_copy']); ?>
			</select>
			<p class="description" id="gp-sale-copy-help"><?php esc_html_e('The original ticket details below are for review. Choose Keep to save them in this draft.', 'gigpress'); ?></p></td></tr>
		<?php
	}
	?>
	<tr><th scope="row"><label for="gp_sale_zone"><?php esc_html_e('Ticket sale timezone', 'gigpress'); ?></label></th>
		<td><select id="gp_sale_zone" name="gp_sale_zone" class="gp-timezone" <?php gigpress_entry_error_attributes('gp_sale_zone', $errors, 'gp-sale-help'); ?>>
			<?php gigpress_entry_options($zones, $selected); ?>
		</select>
		<p class="description" id="gp-sale-help"><?php esc_html_e('Both times are optional. Leave both blank for immediate availability. Saved sale times stay fixed when a show moves.', 'gigpress'); ?></p>
		<?php gigpress_entry_field_error('gp_sale_zone', $errors); ?></td></tr>
	<?php foreach (array('gp_sale_start' => __('Sales open', 'gigpress'), 'gp_sale_end' => __('Sales close', 'gigpress')) as $field => $label) : ?>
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
		<td><p class="description"><?php esc_html_e('Before opening, visitors see the price and opening time. The ticket link and phone appear only during the sale window. Use Preview time above to check local and UTC times.', 'gigpress'); ?></p>
		<p class="gp-sale-preview" role="status"><?php echo esc_html($preview['sale_text'] ?? ''); ?></p></td></tr>
	<?php
}
