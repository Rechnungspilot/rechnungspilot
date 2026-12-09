<template>
    <div>
        <tan-create :tan="tan" @success=""></tan-create>
        <div class="container-fluid">
            <div class="row">
                <div class="col">
                    <div class="form-group" style="margin-bottom: 0;">
                        <input type="search" class="form-control" v-model="searchtext" @input="search" placeholder="suchen..">
                    </div>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary" @click="showFilter = !showFilter">+ Filter</button>
                    <button class="btn btn-outline-secondary" @click="sync" v-show="hasBank"><i class="fas fa-fw fa-sync"></i></button>
                </div>
            </div>
            <form v-show="showFilter" id="filter" class="py-3" @submit.prevent="importTransactions">
                <fieldset class="form-row align-items-end" :disabled="isImporting">
                    <filter-account :options="accounts" v-model="filter.accountId" @input="reloadFirstPage"></filter-account>
                    <template v-if="currentAccount">
                        <div class="col-md-3 form-group">
                            <label for="transaction-import-provider">Quelle</label>
                            <select id="transaction-import-provider" v-model="importProvider" class="form-control" required>
                                <option v-for="(label, value) in importSources" :key="value" :value="value">{{ label }}</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="transaction-import-file">CSV-Datei</label>
                            <div class="custom-file">
                                <input id="transaction-import-file" ref="importFile" type="file" accept=".csv,text/csv"
                                    class="custom-file-input" required @change="updateImportFileName">
                                <label for="transaction-import-file" class="custom-file-label text-truncate" data-browse="Auswählen">
                                    {{ importFileName || 'Keine Datei ausgewählt' }}
                                </label>
                            </div>
                        </div>
                        <div class="col-md-3 form-group">
                            <button type="submit" class="btn btn-primary btn-block">{{ isImporting ? 'Import läuft …' : 'Importieren' }}</button>
                        </div>
                    </template>
                </fieldset>
            </form>
            <div v-if="importError" class="alert alert-danger" role="alert">{{ importError }}</div>
            <div v-if="importResult" class="alert" :class="importHasWarnings ? 'alert-warning' : 'alert-success'" role="status">
                {{ importResult.created }} neu, {{ importResult.known }} bereits bekannt, {{ importResult.conflicts }} widersprüchlich.
                <div v-if="importResult.rules">
                    {{ importResult.rules.expenses_created }} Ausgaben angelegt, {{ importResult.rules.payments_assigned }} Zahlungen zugeordnet,
                    {{ importResult.rules.open }} Regeltreffer offen, {{ importResult.rules.failed }} fehlgeschlagen.
                </div>
            </div>
        </div>
        <br />
        <cash-flow v-if="cashFlow" :key="cashFlowAccount" :flow="cashFlow"></cash-flow>
        <div v-if="isLoading" class="p-5">
            <center>
                <span style="font-size: 48px;">
                    <i class="fas fa-spinner fa-spin"></i><br />
                </span>
                Lade Daten..
            </center>
        </div>
        <table class="table table-hover table-striped bg-white" v-else-if="items.length">
            <thead>
                <tr>
                    <th width="10%">Datum</th>
                    <th width="12%">Konto</th>
                    <th width="18%">Sender/Empfänger</th>
                    <th width="20%">Verwendungszweck</th>
                    <th width="15%">Beleg</th>
                    <th width="8%">Kategorien</th>
                    <th width="10%">Betrag</th>
                    <th class="text-right" width="7%">Aktion</th>
                </tr>
            </thead>
            <tbody>
                <row v-for="(item, index) in items" :item="item" :account-name="accountsById[item.account_id] && accountsById[item.account_id].name" :key="item.id" :uri="uri" @edit="editTransaction(index, $event)"></row>
            </tbody>
        </table>
        <div class="alert alert-dark" v-else><center>Keine Buchungen vorhanden</center></div>
        <nav aria-label="Page navigation example">
            <ul class="pagination" v-show="paginate.lastPage > 1">
                <li class="page-item" v-show="paginate.prevPageUrl">
                    <a class="page-link" href="#" @click.prevent="page--">Previous</a>
                </li>

                <li class="page-item" v-for="n in paginate.lastPage" v-bind:class="{ active: (n == page) }"><a class="page-link" href="#" @click.prevent="page = n">{{ n }}</a></li>

                <li class="page-item" v-show="paginate.nextPageUrl">
                    <a class="page-link" href="#" @click.prevent="page++">Next</a>
                </li>
            </ul>
        </nav>
        <edit :transaction="edit.item" @updated="updated($event)"></edit>
    </div>
</template>

<script>
    import cashFlow from "./cash-flow.vue";
    import row from "./row.vue";
    import edit from "./edit.vue";
    import filterAccount from "../filter/account.vue";
    import filterTags from "../filter/tags.vue";
    import tanCreate from "../bank/tan/create.vue";

    export default {

        components: {
            cashFlow,
            row,
            edit,
            filterAccount,
            filterTags,
            tanCreate,
        },

        props: [
            'accounts',
            'tags',
            'importSources',
            'importUrl',
        ],

        computed: {
            importHasWarnings() {
                if (!this.importResult) {
                    return false;
                }

                const { conflicts, rules } = this.importResult;
                return Boolean(conflicts || (rules && (rules.open || rules.failed)));
            },
            accountsById() {
                return Object.fromEntries(this.accounts.map(account => [account.id, account]));
            },
            currentAccount() {
                return this.accountsById[this.filter.accountId];
            },
            hasBank() {
                return Boolean(this.currentAccount && this.currentAccount.bank_company_id > 0);
            }
        },

        data () {
            return {
                uri: '/buchungen',
                items: [],
                cashFlow: null,
                cashFlowAccount: null,
                requestId: 0,
                isLoading: true,
                isImporting: false,
                importProvider: Object.keys(this.importSources)[0],
                importFileName: '',
                importError: '',
                importResult: null,
                showFilter: true,
                searchtext: '',
                searchTimeout: null,
                page: 1,
                paginate: {
                    nextPageUrl: null,
                    prevPageUrl: null,
                    lastPage: 0,
                },
                filter: {
                    accountId: 0,
                    tags: [],
                },
                edit: {
                    item: [],
                    index: 0,
                },
                tan: {
                    action_path: null,
                    html: '',
                    show: false,
                    tan: '',
                    bank_company_id: 0,
                },
            };
        },

        mounted() {

            this.fetch();

        },

        watch: {
            page () {
                this.fetch();
            },
        },

        methods: {
            reloadFirstPage() {
                if (this.page === 1) {
                    this.fetch();
                } else {
                    this.page = 1;
                }
            },
            updateImportFileName(event) {
                const file = event.target.files[0];
                this.importFileName = file ? file.name : '';
            },
            async importTransactions() {
                const input = this.$refs.importFile;
                const file = input && input.files[0];
                if (!file || this.isImporting) {
                    return;
                }

                const data = new FormData();
                data.append('account_id', this.filter.accountId);
                data.append('provider', this.importProvider);
                data.append('statement', file);

                this.isImporting = true;
                this.importError = '';
                this.importResult = null;
                try {
                    const response = await axios.post(this.importUrl, data, {
                        headers: { Accept: 'application/json' },
                    });
                    this.importResult = response.data;
                    input.value = '';
                    this.importFileName = '';
                    this.reloadFirstPage();
                } catch (error) {
                    const errors = error.response && error.response.data && error.response.data.errors;
                    this.importError = errors
                        ? Object.values(errors).map(messages => messages.join(' ')).join(' ')
                        : 'Der Import konnte nicht abgeschlossen werden.';
                } finally {
                    this.isImporting = false;
                }
            },
            remove(index) {
                this.items.splice(index, 1);
            },
            fetch() {
                var component = this;
                const requestId = ++component.requestId;
                const accountId = component.filter.accountId;
                component.isLoading = true;
                if (component.cashFlowAccount !== accountId) component.cashFlow = null;
                axios.get(this.uri, { params: {
                    searchtext: component.searchtext,
                    page: component.page,
                    account_id: accountId,
                    tags: component.filter.tags.join(','),
                    include_cash_flow: 1,
                } })
                    .then(function (response) {
                        if (requestId !== component.requestId) return;
                        if (JSON.stringify(component.cashFlow) !== JSON.stringify(response.data.cash_flow)) {
                            component.cashFlow = response.data.cash_flow;
                        }
                        component.cashFlowAccount = accountId;
                        component.items = response.data.data;
                        component.page = response.data.current_page;
                        component.paginate.nextPageUrl = response.data.next_page_url;
                        component.paginate.prevPageUrl = response.data.prev_page_url;
                        component.paginate.lastPage = response.data.last_page;
                        component.isLoading = false;
                    })
                    .catch(function (error) {
                        if (requestId === component.requestId) component.isLoading = false;
                        console.log(error);
                    });
            },
            search () {
                var component = this;
                if (component.searchTimeout)
                {
                    clearTimeout(component.searchTimeout);
                    component.searchTimeout = null;
                }
                component.searchTimeout = setTimeout(function () {
                    component.reloadFirstPage();
                }, 300);
            },
            editTransaction(index, item) {
                this.edit.item = item;
                this.edit.index = index;
                $('#transaction-edit').modal('show');
            },
            updated(transaction) {
                Vue.set(this.items, this.edit.index, transaction)
                $('#transaction-edit').modal('hide');
                this.fetch();
            },
            sync() {
                var component = this;
                component.isLoading = true;

                axios.get(component.currentAccount.path + '/sync')
                    .then(function (response) {
                        component.isLoading = false;
                        component.tan = response.data.tan;
                        Vue.success('Buchungen erfolgreich synchronisiert');
                        component.fetch();
                    })
                    .catch(function (error) {
                        console.log(error);
                    });
            }
        },
    };
</script>
