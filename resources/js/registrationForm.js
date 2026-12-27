/**
 * State of the four-step registration request form (registrationRequest/create.blade.php).
 *
 * A contact is identified by a key: "c12" is a saved contact, "n1" is one added in this form.
 */
export default (config) => ({
    step: config.step,
    label: config.label,
    extensionId: config.extensionId,
    years: config.years,
    // Result of the availability check; null until the current name is checked.
    check: config.check,
    checking: false,
    newContacts: [],
    roles: Object.fromEntries(Object.keys(config.roles).map((role) => [role, ''])),
    editedKey: null,
    contactRole: null,
    addedContact: '',
    nameServers: config.nameServers,
    noNameServers: config.noNameServers,
    submitting: false,

    init() {
        this.restoreParties();

        this.$watch('label', () => this.resetCheck());
        this.$watch('extensionId', () => this.resetCheck());
        this.$watch('step', () => {
            this.$nextTick(() => this.$root.querySelector(`[data-step="${this.step}"] h3`).focus());
        });
    },

    /** Rebuild the chosen contacts from the parties of a rejected form. */
    restoreParties() {
        for (const [index, party] of Object.entries(config.parties)) {
            let key = `c${party.contact_id}`;

            if (party.new) {
                const prefix = `parties.${index}.new.`;
                const errors = Object.entries(config.errors)
                    .filter(([field]) => field.startsWith(prefix))
                    .flatMap(([, messages]) => messages);

                key = this.addContact(party.new, errors);
            } else if (!this.contact(key)) {
                continue;
            }

            for (const role of Object.values(party.roles ?? {})) {
                if (role in this.roles) {
                    this.roles[role] = key;
                }
            }
        }
    },

    // Step 1: name

    get fullName() {
        return `${this.label.trim().toLowerCase()}.${config.extensions[this.extensionId] ?? ''}`;
    },

    resetCheck() {
        this.check = null;
    },

    async checkAvailability() {
        const name = this.fullName;
        this.check = null;
        this.checking = true;

        let result;
        try {
            const { data } = await window.axios.post(config.checkUrl, {
                label: this.label,
                domain_extension_id: this.extensionId,
            });
            result = { available: data.available, message: data.message };
        } catch (error) {
            result = {
                available: false,
                message:
                    error.response?.status === 422
                        ? Object.values(error.response.data.errors).flat().join('\n')
                        : 'Provera trenutno nije moguća. Osvežite stranicu i pokušajte ponovo.',
            };
        }

        this.checking = false;

        // The answer is of no use when the name was changed in the meantime.
        if (name === this.fullName) {
            this.check = result;
        }
    },

    // Step 2: contacts

    contact(key) {
        const added = this.newContacts.find((contact) => contact.key === key);

        if (!added) {
            return config.contacts[key];
        }

        const { type, company_name, first_name, last_name, email } = added.data;

        return {
            name: type === 'company' && company_name ? company_name : `${first_name ?? ''} ${last_name ?? ''}`,
            email: email ?? '',
        };
    },

    addContact(data, errors = []) {
        const key = `n${1 + Math.max(0, ...this.newContacts.map((contact) => Number(contact.key.slice(1))))}`;
        this.newContacts.push({ key, data, errors });

        return key;
    },

    isUsed(key) {
        return Object.values(this.roles).includes(key);
    },

    /** Open the contact dialog, either for a new contact of the given role or to edit an added one. */
    openContact({ role = null, key = null }) {
        this.contactRole = role;
        this.editedKey = key;

        const data = this.newContacts.find((contact) => contact.key === key)?.data ?? { country: 'RS' };

        for (const field of this.$refs.contactForm.elements) {
            if (field.name) {
                field.value = data[field.name] ?? '';
                // Lets x-model of the contact fields notice the new value.
                field.dispatchEvent(new Event('change'));
            }
        }

        this.$refs.contactDialog.showModal();
    },

    get editedErrors() {
        return this.newContacts.find((contact) => contact.key === this.editedKey)?.errors ?? [];
    },

    saveContact() {
        const data = Object.fromEntries(new FormData(this.$refs.contactForm));

        if (this.editedKey) {
            Object.assign(
                this.newContacts.find((contact) => contact.key === this.editedKey),
                { data, errors: [] },
            );
        } else {
            const key = this.addContact(data);
            this.roles[this.contactRole] = key;
            this.addedContact = this.contact(key).name;
        }

        this.$refs.contactDialog.close();
    },

    removeContact(key) {
        for (const role in this.roles) {
            if (this.roles[role] === key) {
                this.roles[role] = '';
            }
        }

        this.newContacts = this.newContacts.filter((contact) => contact.key !== key);
        this.addedContact = '';
    },

    /** One party per chosen contact, with all of its roles. */
    get parties() {
        const keys = [...new Set(Object.values(this.roles).filter(Boolean))];

        return keys.map((key) => ({
            key,
            contact: this.contact(key),
            roles: Object.keys(this.roles).filter((role) => this.roles[role] === key),
        }));
    },

    /** Names and values of the hidden inputs that send the parties. */
    get partyInputs() {
        return this.parties.flatMap(({ key, roles }, index) => {
            const added = this.newContacts.find((contact) => contact.key === key);
            const contact = added
                ? Object.entries(added.data).map(([field, value]) => [`[new][${field}]`, value])
                : [['[contact_id]', key.slice(1)]];

            return [...contact, ...roles.map((role) => ['[roles][]', role])].map(([name, value]) => ({
                name: `parties[${index}]${name}`,
                value: value ?? '',
            }));
        });
    },

    // Step 3: name servers

    get enteredNameServers() {
        return this.noNameServers ? [] : this.nameServers.map((server) => server.trim()).filter(Boolean);
    },

    // Moving between the steps

    get canContinue() {
        switch (this.step) {
            case 1:
                return this.check?.available === true;
            case 2:
                return (
                    Object.values(this.roles).every(Boolean) &&
                    this.newContacts.every((contact) => !contact.errors.length || !this.isUsed(contact.key))
                );
            case 3:
                return this.noNameServers || this.enteredNameServers.length >= 2;
            default:
                return false;
        }
    },

    next() {
        if (this.canContinue) {
            this.step++;
        }
    },

    /** Enter in a field submits the form, but before the last step it only moves forward. */
    submit(event) {
        if (this.step === 4 && !this.submitting) {
            this.submitting = true;

            return;
        }

        event.preventDefault();

        if (this.step === 1 && !this.canContinue) {
            if (!this.checking) {
                this.checkAvailability();
            }
        } else {
            this.next();
        }
    },
});
