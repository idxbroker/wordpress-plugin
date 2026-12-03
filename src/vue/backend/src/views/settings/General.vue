<template>
    <TwoColumn title="General Settings">
        <idx-block className="form-content__label">
            <idx-block tag="h2" className="form-content__title">Connect Your IDX Broker Account</idx-block>
            <p>Your API Key is required to access data from the API. The API allows you to use the plugin to access feature properties, custom city lists, and more.</p>
        </idx-block>
        <APIKey
            :apiKey="localStateValues.apiKey"
            :devPartnerKey="localStateValues.devPartnerKey"
            :disabled="formDisabled"
            :error="error || (!isValid && !loading)"
            :loading="formDisabled || loading"
            :success="success"
            :showRefresh="true"
            @refreshPluginOptions="refreshPluginOptions"
            @form-field-update="formUpdate"
        />
        <GeneralSettings
            :formDisabled="formDisabled"
            :showSslVerify="true"
            v-bind="localStateValues"
            @form-field-update="formUpdate"
            @ssl-verify-change="saveSslVerify"
        />
        <idx-button size="lg" @click="save">Save</idx-button>
        <template #related>
            <RelatedLinks :relatedLinks="relatedLinks"/>
        </template>
    </TwoColumn>
</template>
<script>
import { mapState } from 'vuex'
import { PRODUCT_REFS } from '@/data/productTerms'
import APIKey from '@/components/APIKey.vue'
import GeneralSettings from '@/templates/GeneralSettings'
import RelatedLinks from '@/components/RelatedLinks.vue'
import TwoColumn from '@/templates/layout/TwoColumn'
import pageGuard from '@/mixins/pageGuard'
import standaloneSettingsActions from '@/mixins/standaloneSettingsActions'
const { general: { repo } } = PRODUCT_REFS
export default {
    name: 'standalone-general-settings',
    inject: [repo],
    mixins: [pageGuard, standaloneSettingsActions],
    components: {
        APIKey,
        GeneralSettings,
        RelatedLinks,
        TwoColumn
    },
    data () {
        return {
            error: false,
            success: false,
            loading: false
        }
    },
    computed: {
        ...mapState({
            isValid: state => state.general.isValid
        })
    },
    methods: {
        save (path = '', changes = this.formChanges, saveText = '') {
            this.error = false
            this.success = false
            this.loading = true
            this.saveHandler(this[repo], path, changes, saveText).then(async x => {
                this.loading = true
                const { data } = await this[repo].get('apiKeyIsValid')
                this.$store.dispatch(`${this.module}/setItem`, { key: 'isValid', value: data.isValid })
                this.loading = false
                this.error = !data.isValid
                this.success = data.isValid
                this.scrollToTop()
            })
        },
        /*
         * Saves the certificate-verification setting right away, on its own, so it
         * doesn't wait for the Save button or save any other unsaved changes.
         */
        async saveSslVerify (value) {
            this.formDisabled = true
            try {
                const { status } = await this[repo].post({ verifySSL: value })
                if (status === 204) {
                    this.$store.dispatch(`${this.module}/setItem`, { key: 'verifySSL', value })
                    this.showNotification(value ? 'Secure connection checks are on.' : 'Secure connection checks are off.', false)
                } else {
                    this.showNotification('We\'re experiencing a problem, please try again', true)
                }
            } catch (error) {
                this.showNotification('We\'re experiencing a problem, please try again', true)
            }
            this.formDisabled = false
        },
        showNotification (text, error) {
            this.scrollToTop()
            this.$store.dispatch('alerts/setItem', { key: 'notification', value: { show: true, error, text } })
            setTimeout(() => {
                this.$store.dispatch('alerts/setItem', { key: 'notification', value: { show: false, error, text } })
            }, 3000)
        },
        refreshPluginOptions () {
            this.save('', { apiKey: this.localStateValues.apiKey }, 'Plugin Options have been refreshed.')
        }
    },
    created () {
        this.module = 'general'
        this.relatedLinks = [
            {
                text: 'Where can I find my API key?',
                href: 'https://support.idxbroker.com/s/article/api-key'
            },
            {
                text: 'Setting up a wrapper',
                href: 'https://support.idxbroker.com/s/article/automatically-create-wordpress-dynamic-wrapper'
            }
        ]
        this.errorMessage = 'We couldn’t find an account with the provided API key'
        this.loading = true
        this.error = false
        this.success = false
        this.loadData(this[repo])
        this.loadData(this[repo], 'apiKeyIsValid')
        this.loading = false
        this.error = !this.isValid
        this.success = this.isValid
    }
}
</script>
