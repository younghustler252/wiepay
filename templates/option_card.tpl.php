<?php
$id = (string) ($id ?? 'option');
$name = (string) ($name ?? 'option');
$value = (string) ($value ?? '');
$label = (string) ($label ?? '');
$description = (string) ($description ?? '');
$icon = (string) ($icon ?? 'fa-money-check-dollar');
$checked = !empty($checked);
$fields = $fields ?? [];
?>
<div class="option">
    <input class="option-input sr-only" type="radio" id="<?php echo htmlspecialchars($id); ?>"
           name="<?php echo htmlspecialchars($name); ?>" value="<?php echo htmlspecialchars($value); ?>"
           <?php echo $checked ? 'checked' : ''; ?> required>
    <label class="option-card" for="<?php echo htmlspecialchars($id); ?>">
        <span class="option-icon" aria-hidden="true"><i class="fas <?php echo htmlspecialchars($icon); ?>"></i></span>
        <span class="min-w-0 flex-1">
            <strong class="block text-sm text-foreground"><?php echo htmlspecialchars($label); ?></strong>
            <?php if ($description !== ''): ?>
                <span class="block text-sm text-muted-foreground"><?php echo htmlspecialchars($description); ?></span>
            <?php endif; ?>
        </span>
        <span class="option-dot" aria-hidden="true"></span>
    </label>

    <?php // A method may ask for one more answer of its own. ?>
    <?php if (!empty($fields)): ?>
        <div class="option-fields">
            <?php foreach ($fields as $field): ?>
                <div class="field">
                    <span class="label"><?php echo htmlspecialchars($field['label']); ?></span>
                    <?php if ($field['type'] == 'select'): ?>
                        <select class="input" name="<?php echo htmlspecialchars($field['name']); ?>"
                                aria-label="<?php echo htmlspecialchars($field['label']); ?>">
                            <?php foreach ($field['options'] as $optionValue => $text): ?>
                                <option value="<?php echo htmlspecialchars((string) $optionValue); ?>"
                                    <?php echo (string) $optionValue === $field['value'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($text); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input class="input" type="text" name="<?php echo htmlspecialchars($field['name']); ?>"
                               value="<?php echo htmlspecialchars($field['value']); ?>"
                               aria-label="<?php echo htmlspecialchars($field['label']); ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>  