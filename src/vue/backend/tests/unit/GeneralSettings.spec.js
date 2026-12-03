import { mount } from '@vue/test-utils'
import GeneralSettings from '@/templates/GeneralSettings.vue'

// Minimal stand-ins for the idxstrap components the template uses.
const passThrough = { template: '<div><slot /></div>' }
const stubs = {
    'idx-block': passThrough,
    'idx-form-group': passThrough,
    'idx-form-input': true,
    'idx-custom-select': true,
    'idx-toggle-slider': {
        props: ['active', 'label'],
        template: '<button class="toggle" :data-label="label" :data-active="String(active)" @click="$emit(\'toggle\')"></button>'
    },
    SslVerifyWarning: {
        props: ['show'],
        template: '<div v-if="show" class="ssl-warning"><button class="cancel" @click="$emit(\'cancel\')"></button><button class="confirm" @click="$emit(\'confirm\')"></button></div>'
    }
}

function mountSettings (propsData = {}) {
    return mount(GeneralSettings, {
        propsData: { showSslVerify: true, verifySSL: true, ...propsData },
        stubs,
        mocks: { $idxStrap: { prefix: '' } }
    })
}

const sslToggle = wrapper => wrapper.find('.toggle[data-label="Verify secure connection"]')

describe('GeneralSettings secure connection toggle', () => {
    it('is hidden unless showSslVerify is set', () => {
        const wrapper = mountSettings({ showSslVerify: false })
        expect(sslToggle(wrapper).exists()).toBe(false)
    })

    it('shows the toggle on when verifySSL is true', () => {
        const wrapper = mountSettings()
        expect(sslToggle(wrapper).attributes('data-active')).toBe('true')
    })

    it('opens the warning instead of turning checks off', async () => {
        const wrapper = mountSettings()
        await sslToggle(wrapper).trigger('click')
        expect(wrapper.find('.ssl-warning').exists()).toBe(true)
        expect(wrapper.emitted('ssl-verify-change')).toBeFalsy()
    })

    it('keeps checks on when the warning is cancelled', async () => {
        const wrapper = mountSettings()
        await sslToggle(wrapper).trigger('click')
        await wrapper.find('.ssl-warning .cancel').trigger('click')
        expect(wrapper.find('.ssl-warning').exists()).toBe(false)
        expect(wrapper.emitted('ssl-verify-change')).toBeFalsy()
    })

    it('turns checks off only after the warning is confirmed', async () => {
        const wrapper = mountSettings()
        await sslToggle(wrapper).trigger('click')
        await wrapper.find('.ssl-warning .confirm').trigger('click')
        expect(wrapper.find('.ssl-warning').exists()).toBe(false)
        expect(wrapper.emitted('ssl-verify-change')).toEqual([[false]])
    })

    it('turns checks back on without a warning', async () => {
        const wrapper = mountSettings({ verifySSL: false })
        await sslToggle(wrapper).trigger('click')
        expect(wrapper.find('.ssl-warning').exists()).toBe(false)
        expect(wrapper.emitted('ssl-verify-change')).toEqual([[true]])
    })

    it('never stages the change with the Save button', async () => {
        const wrapper = mountSettings()
        await sslToggle(wrapper).trigger('click')
        await wrapper.find('.ssl-warning .confirm').trigger('click')
        const staged = (wrapper.emitted('form-field-update') || []).filter(([e]) => e.key === 'verifySSL')
        expect(staged).toEqual([])
    })
})
