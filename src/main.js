import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import Icon from './components/Icon.vue'
import './assets/styles/variables.css'
import './assets/styles/global.css'

const app = createApp(App)
app.use(router)
app.component('Icon', Icon)
app.mount('#app')
