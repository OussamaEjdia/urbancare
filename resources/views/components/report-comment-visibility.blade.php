<fieldset class="form-group">
    <legend class="form-label">Visibilité du message</legend>
    <label class="checkbox-row">
        <input type="radio" name="is_internal" value="1" @checked((string) old('is_internal', '1') === '1')>
        <span>Note interne (équipe municipale)</span>
    </label>
    <label class="checkbox-row">
        <input type="radio" name="is_internal" value="0" @checked((string) old('is_internal', '1') === '0')>
        <span>Commentaire public (sur la fiche après validation)</span>
    </label>
    <p class="form-hint">Avant de publier, retirez les noms, coordonnées et autres données personnelles.</p>
</fieldset>
