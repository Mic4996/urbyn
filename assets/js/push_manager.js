// assets/js/push_manager.js
export default class PushManager {
    constructor(vapidPublicKey) {
        this.vapidPublicKey = vapidPublicKey;
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            console.warn("Notificações Push não são suportadas.");
            return;
        }
        this.registerServiceWorker();
        this.logEvents = false;
    }

    async registerServiceWorker() {
        try {
            const registration = await navigator.serviceWorker.register(
               `/js/service-worker.js`
            );
            if (this.logEvents) {
                console.log('Service Worker registado com sucesso.');
            }
            await this.subscribeUser(registration);
        } catch (error) {
            console.error('Falha ao registar Service Worker:', error);
        }
    }

    async subscribeUser(registration) {
        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') return;

            let subscription = await registration.pushManager.getSubscription();
            if (subscription === null) {
                const convertedVapidKey = this.urlBase64ToUint8Array(this.vapidPublicKey);
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: convertedVapidKey
                });
            }
            
            const response = await fetch(`/api/push/subscribe`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(subscription),
            });
            const data = await response.json();
            if (response.ok) {
                if (this.logEvents) {
                    console.log(data.message);
                }
            } else {
                console.error('Erro:', data.message);
            }
        } catch (error) {
            console.error('Falha ao inscrever para notificações push:', error);
        }
    }

    urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }
}
