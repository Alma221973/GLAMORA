<label class="field">Estado
    <select class="control" name="activo">
        <option value="1" @selected(old('activo', $activo))>Activo</option>
        <option value="0" @selected(!old('activo', $activo))>Inactivo</option>
    </select>
</label>
