<template>
    <idx-dialog :show="show" customClass="ssl-warning-dialog" @dismiss="$emit('cancel')">
        <template v-slot:header>
            <idx-block className="dialog-header ssl-warning-dialog__header">
                <idx-block :id="titleId" className="dialog-header__title">Turn off secure connection checks?</idx-block>
                <idx-block className="dialog-header__dismiss">
                    <span role="button" tabindex="0" @click="$emit('cancel')" @keydown.enter="$emit('cancel')">Close ×</span>
                </idx-block>
            </idx-block>
        </template>
        <idx-block
            className="ssl-warning-dialog__body"
            role="alertdialog"
            aria-modal="true"
            :aria-labelledby="titleId"
            :aria-describedby="bodyId"
        >
            <idx-block :id="bodyId">
                <idx-block tag="p" className="ssl-warning-dialog__warning">
                    <strong>Warning: this can expose your site to attackers.</strong>
                </idx-block>
                <p>
                    Turning this off stops IMPress from verifying that it is connecting to IDX Broker's real,
                    secure (https) servers. Anyone who can intercept your site's network traffic could then
                    feed it fake listings, agent profiles and lead data, including malicious code that runs in
                    your visitors' and administrators' browsers.
                </p>
                <p>
                    Only turn this off if IDX Broker support has asked you to, and turn it back on as soon as possible.
                </p>
            </idx-block>
            <idx-block className="ssl-warning-dialog__actions">
                <idx-button ref="keepButton" size="lg" @click="$emit('cancel')">Keep checks on</idx-button>
                <idx-button size="lg" theme="danger" @click="$emit('confirm')">Turn off checks</idx-button>
            </idx-block>
        </idx-block>
    </idx-dialog>
</template>
<script>
export default {
    name: 'SslVerifyWarning',
    props: {
        show: {
            type: Boolean,
            default: false
        }
    },
    created () {
        this.titleId = `${this.$idxStrap.prefix}sslWarningTitle`
        this.bodyId = `${this.$idxStrap.prefix}sslWarningBody`
    },
    watch: {
        // Put focus on the safe choice when the warning opens.
        show (isShown) {
            if (isShown) {
                this.$nextTick(() => {
                    const keep = this.$refs.keepButton
                    if (keep && keep.$el) {
                        keep.$el.focus()
                    }
                })
            }
        }
    }
}
</script>
<style lang="scss">
@import '~@idxbrokerllc/idxstrap/dist/styles/components/dialog';
@import '~@idxbrokerllc/idxstrap/dist/styles/components/buttons';

.ssl-warning-dialog {
    --dialog-header-height: 48px;
    z-index: 99999;

    .dialog__container {
        max-width: 640px;
    }
}

.ssl-warning-dialog__header {
    align-items: center;
    background: $gray-800;
    color: $white;
    display: flex;
    height: var(--dialog-header-height);
    justify-content: space-between;
    letter-spacing: 1.6px;
    padding: 0 var(--space-4);
    text-transform: uppercase;

    .dialog-header__dismiss span {
        cursor: pointer;
    }
}

.ssl-warning-dialog__body {
    padding: var(--space-6);

    p {
        margin-bottom: var(--space-4);
    }
}

.ssl-warning-dialog__warning {
    color: $danger;
    font-size: 1.125rem;
}

.ssl-warning-dialog__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--space-4);
    justify-content: flex-end;
    margin-top: var(--space-6);
}
</style>
