const state = {
    apiKey: '',
    devPartnerKey: '',
    optOut: false,
    isValid: true,
    reCAPTCHA: false,
    updateFrequency: 'five_minutes',
    verifySSL: true,
    wrapperName: ''
}

export default {
    namespaced: true,
    state
}
