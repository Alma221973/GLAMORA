<label class="field">Por página
    <select class="control" name="per_page">
        @foreach ([10, 20, 50] as $cantidad)
            <option @selected((int) request('per_page', 10) === $cantidad)>{{ $cantidad }}</option>
        @endforeach
    </select>
</label>
