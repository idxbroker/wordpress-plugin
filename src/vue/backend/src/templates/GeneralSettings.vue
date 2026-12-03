<template>
    <idx-block
        tag="fieldset"
        :className="{
            'form-content': true,
            'form-content--disabled': formDisabled
        }">
        <idx-form-group>
            <idx-block className="form-content__label">
                <idx-block
                    :id="`${$idxStrap.prefix}wrapperNameLabel`"
                    tag="h2"
                    className="form-content__title"
                >
                    Create Your Global Website Wrapper
                </idx-block>
                <p>
                    Creating your Global Website Wrapper will set the overall styling of
                    your IDX Broker pages. Setting this up will match the IDX pages to your
                    website design automatically every few hours.
                </p>
            </idx-block>
            <idx-form-input
                :aria-labelledby="`${$idxStrap.prefix}wrapperNameLabel`"
                type="text"
                :disabled="formDisabled"
                :id="`${$idxStrap.prefix}wrapperName`"
                :value="wrapperName"
                @change="$emit('form-field-update',{ key: 'wrapperName', value: $event.target.value })"
            />
        </idx-form-group>
        <idx-form-group>
            <idx-block className="form-content__label">
                <idx-block tag="h2" className="form-content__title">Google reCAPTCHA</idx-block>
                <p>Google reCAPTCHA v3 helps to prevent spammers from filling out your forms.</p>
            </idx-block>
            <idx-block className="form-content__toggle">
                {{ toggleLabel }}
                <idx-toggle-slider
                    uncheckedState="No"
                    checkedState="Yes"
                    :active="reCAPTCHA"
                    :disabled="formDisabled"
                    :label="toggleLabel"
                    @toggle="$emit('form-field-update',{ key: 'reCAPTCHA', value: !reCAPTCHA })"
                ></idx-toggle-slider>
            </idx-block>
        </idx-form-group>
        <idx-form-group>
            <idx-block className="form-content__label">
                <idx-block tag="h2" className="form-content__title">Update Frequency</idx-block>
                <p>Choose how often IMPress syncs your IDX Broker pages. This does not control imported listings, which update on their own twice daily schedule.</p>
            </idx-block>
            <idx-custom-select
                ariaLabel="Update Frequency"
                :disabled="formDisabled"
                :selected="updateFrequency"
                :options="updateFrequencyOptions"
                @selected-item="$emit('form-field-update', { key: 'updateFrequency', value: $event.value })"
            />
        </idx-form-group>
        <idx-form-group>
            <idx-block className="form-content__label">
                <idx-block tag="h2" className="form-content__title">Install Information Data Collection</idx-block>
                <p>IDX Broker collects general install information to help improve our WordPress plugins.</p>
            </idx-block>
            <idx-block className="form-content__toggle">
                {{ dataCollectionLabel }}
                <idx-toggle-slider
                    uncheckedState="No"
                    checkedState="Yes"
                    :active="optOut"
                    :disabled="formDisabled"
                    :label="dataCollectionLabel"
                    @toggle="$emit('form-field-update',{ key: 'optOut', value: !optOut })"
                ></idx-toggle-slider>
            </idx-block>
        </idx-form-group>
        <idx-form-group v-if="showSslVerify">
            <idx-block className="form-content__label">
                <idx-block tag="h2" className="form-content__title">Verify IDX Broker Secure Connection</idx-block>
                <p>Checks that IMPress is connecting to IDX Broker's real, secure servers before trusting any listing, agent or lead data. Keep this on unless IDX Broker support asks you to turn it off. Changes to this setting are saved immediately.</p>
            </idx-block>
            <idx-block className="form-content__toggle">
                {{ sslVerifyLabel }}
                <idx-toggle-slider
                    :key="sslToggleKey"
                    uncheckedState="No"
                    checkedState="Yes"
                    :active="verifySSL"
                    :disabled="formDisabled"
                    :label="sslVerifyLabel"
                    @toggle="sslVerifyToggled"
                ></idx-toggle-slider>
            </idx-block>
            <SslVerifyWarning
                :show="showSslWarning"
                @cancel="cancelSslWarning"
                @confirm="confirmSslWarning"
            />
        </idx-form-group>
    </idx-block>
</template>
<script>
import SslVerifyWarning from '@/components/SslVerifyWarning.vue'

export default {
    name: 'GeneralSettings',
    inheritAttrs: false,
    components: {
        SslVerifyWarning
    },
    data () {
        return {
            showSslWarning: false,
            sslToggleKey: 0
        }
    },
    methods: {
        // Turning checks back on needs no warning. Turning them off asks first.
        sslVerifyToggled () {
            if (this.verifySSL) {
                this.showSslWarning = true
            } else {
                this.$emit('ssl-verify-change', true)
            }
        },
        cancelSslWarning () {
            this.showSslWarning = false
            // Re-render the toggle so its checkbox matches the unchanged setting.
            this.sslToggleKey++
        },
        confirmSslWarning () {
            this.showSslWarning = false
            this.$emit('ssl-verify-change', false)
        }
    },
    props: {
        showSslVerify: {
            type: Boolean,
            default: false
        },
        verifySSL: {
            type: Boolean,
            default: true
        },
        optOut: {
            type: Boolean,
            default: false
        },
        reCAPTCHA: {
            type: Boolean,
            default: false
        },
        updateFrequency: {
            type: String,
            default: 'five_minutes'
        },
        wrapperName: {
            type: String,
            default: ''
        },
        formDisabled: {
            type: Boolean,
            default: false
        }
    },
    created () {
        this.toggleLabel = 'Enable Google reCAPTCHA'
        this.dataCollectionLabel = 'Opt-Out'
        this.sslVerifyLabel = 'Verify secure connection'
        this.updateFrequencyOptions = [
            { value: 'five_minutes', label: 'Every 5 Minutes' },
            { value: 'hourly', label: 'Hourly' },
            { value: 'twice_daily', label: 'Twice Daily' },
            { value: 'daily', label: 'Daily' },
            { value: 'weekly', label: 'Weekly' },
            { value: 'two_weeks', label: 'Every 2 Weeks' },
            { value: 'monthly', label: 'Monthly' },
            { value: 'disabled', label: 'Disabled' }
        ]
    }
}
</script>
<style lang="scss">
@import '~@idxbrokerllc/idxstrap/dist/styles/components/customSelect';
@import '~@idxbrokerllc/idxstrap/dist/styles/components/toggleSlider';
</style>
