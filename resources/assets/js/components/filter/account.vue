<template>
    <div class="col-md-3">
        <div class="form-group">
            <label for="filter-contact">Konten</label>
            <select class="form-control" id="filter-contact" :value="value" @change="$emit('input', Number($event.target.value))">
                <option :value="0">Alle Konten</option>
                <option v-for="option in options" :key="option.id" :value="option.id">{{ option.name }}</option>
            </select>
        </div>
    </div>
</template>

<script>
    export default {
        props: ['options', 'value'],
    };
</script>
