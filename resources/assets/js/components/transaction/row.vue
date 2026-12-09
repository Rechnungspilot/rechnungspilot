<template>
    <tr>
        <td class="align-middle">{{ date }}</td>
        <td class="align-middle">{{ accountName || '–' }}</td>
        <td class="align-middle">{{ item.name }}</td>
        <td class="align-middle">{{ item.reference || item.text || '–' }}</td>
        <td class="align-middle">
            <div v-for="payment in linkedPayments" :key="payment.id">
                <a :href="payment.receipt.path">{{ payment.receipt.name || 'Beleg öffnen' }} ({{ (payment.data['amount'] / 100).format(2, ',', '.') }} €)</a>
            </div>
            <span v-if="!linkedPayments.length">–</span>
        </td>
        <td class="align-middle">{{ item.tagsString }}</td>
        <td class="align-middle" :class="{'text-danger': item.type == 'debit', 'text-success': item.type == 'credit'}">{{ amount.format(2, ',', '.') }}</td>
        <td class="align-middle text-right">
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-secondary" title="Bearbeiten" @click="$emit('edit', item)"><i class="fas fa-fw fa-edit"></i></button>
            </div>
        </td>
    </tr>
</template>

<script>
    import moment from "moment";

    export default {

        props: [ 'item', 'uri', 'companies', 'accountName' ],

        data () {
            return {
                id: this.item.id,
                companyId: this.item.transactionable_id,
                transactionableId: this.item.transactionable_id
            };
        },

        computed: {
            linkedPayments() {
                return this.item.payments.filter(payment => payment.receipt);
            },
            date() {
                return moment(this.item.date).format('DD.MM.YYYY');
            },
            amount() {
                return this.item.amount / 100 * (this.item.type == 'debit' ? -1 : 1);
            }
        },

        methods: {
            create() {
                var component = this;
                axios.put(component.uri + '/' + component.item.id, {
                    transactionable_id: component.companyId,
                }).then( function (response) {
                    component.transactionableId = component.companyId;
                    component.$emit("updated", response.data);
                });
            },
            destroy() {

            },
        },
    };
</script>
