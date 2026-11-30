<select class="form-input w-auto" aria-label="Apariencia" data-appearance-select>
    <option value="system" @selected(($appearance ?? 'system') === 'system')>Sistema</option>
    <option value="light" @selected(($appearance ?? 'system') === 'light')>Claro</option>
    <option value="dark" @selected(($appearance ?? 'system') === 'dark')>Oscuro</option>
</select>
