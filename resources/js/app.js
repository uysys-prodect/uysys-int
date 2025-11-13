import { createApp } from 'vue';
import ChatBox from './components/ChatBox.vue';

const app = createApp({});
app.component('chat-box', ChatBox);
app.mount('#app');
