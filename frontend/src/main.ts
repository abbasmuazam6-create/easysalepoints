import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import './assets/main.css';
import { refreshCsrfToken } from './api';

// FontAwesome
import { library } from '@fortawesome/fontawesome-svg-core';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Chart, registerables } from 'chart.js';
Chart.register(...registerables);
library.add(faPlusCircle);
library.add(faPlusCircle, faTags);
library.add(fas, far);
library.add(fas, far);

// ============================================================
// SOLID ICONS
// ============================================================
import { 
  faSpinner, 
  faChevronUp, 
  faChevronDown, 
  faChevronLeft, 
  faChevronRight,
  faXmark, 
  faMagnifyingGlass, 
  faPlus, 
  faTrashCan,
  faPenToSquare, 
  faBox, 
  faCircleCheck, 
  faCircleXmark, 
  faTriangleExclamation,
  faCircleInfo, 
  faInbox, 
  faCheck, 
  faStar, 
  faArrowRight, 
  faArrowLeft,
  faUser, 
  faUsers, 
  faCartShopping, 
  faTruck, 
  faCoins,
  faCreditCard, 
  faChartSimple, 
  faGear, 
  faBoxesStacked, 
  faTag,
  faBarcode, 
  faLayerGroup, 
  faCubes, 
  faHashtag,
  faShieldHalved, 
  faClock, 
  faBell,
  faMoon, 
  faSun, 
  faSignOutAlt,
  faFolder,
  faArrowDown,
  faCashRegister,
  faMobileScreen,
  faMicrochip,
  faCar,
  faSeedling,
  faTractor,
  faHammer,
  faCouch,
  faChair,
  faScissors,
  faTShirt,
  faPlug,
  faBasketShopping,
  faCartPlus,
  faReceipt,
  faFileInvoice,
  faPrint,
  faDownload,
  faUpload,
  faCloudArrowUp,
  faCircleExclamation,
  faPen,
  faEye,
  faEyeSlash,
  faEnvelope,
  faLock,
  faPhone,
  faAddressCard,
  faBuilding,
  faMapMarkerAlt,
  faStore,
  faGrip,
  faArrowUp,
  faPrescriptionBottle,
  faPills,
   faListUl,
  faFileUpload,
  faMoneyBillTransfer,
  faSlidersH,
  faChartLine,
  faArrowRightArrowLeft,
  faPlusCircle,
  faTags,
  fas
} from '@fortawesome/free-solid-svg-icons';

// ============================================================
// REGULAR ICONS
// ============================================================
import { 
  faCircleCheck as faCircleCheckReg,
  faCircleXmark as faCircleXmarkReg,
  faPenToSquare as faPenToSquareReg,
  faTrashCan as faTrashCanReg,
  faUser as faUserReg,
  faClock as faClockReg,
  faCreditCard as faCreditCardReg,
  faEnvelope as faEnvelopeReg,
  faBell as faBellReg,
  faFolder as faFolderReg,
  far
} from '@fortawesome/free-regular-svg-icons';

// ============================================================
// ADD ALL ICONS TO LIBRARY
// ============================================================

// SOLID ICONS
library.add(
  faSpinner, faChevronUp, faChevronDown, faChevronLeft, faChevronRight,
  faXmark, faMagnifyingGlass, faPlus, faTrashCan, faPenToSquare,
  faBox, faCircleCheck, faCircleXmark, faTriangleExclamation,
  faCircleInfo, faInbox, faCheck, faStar, faArrowRight, faArrowLeft,
  faUser, faUsers, faCartShopping, faTruck, faCoins,
  faCreditCard, faChartSimple, faGear, faBoxesStacked, faTag,
  faBarcode, faLayerGroup, faCubes, faHashtag,
  faShieldHalved, faClock, faBell,
  faMoon, faSun, faSignOutAlt, faFolder, faArrowDown,
  faCashRegister, faMobileScreen, faMicrochip,
  faCar, faSeedling, faTractor, faHammer, faCouch, faChair,
  faScissors, faTShirt, faPlug, faBasketShopping, faCartPlus,
  faReceipt, faFileInvoice, faPrint, faDownload, faUpload,
  faCloudArrowUp, faCircleExclamation, faPen,
  faEye, faEyeSlash, faEnvelope, faLock, faPhone,
  faAddressCard, faBuilding, faMapMarkerAlt, faStore,
  faGrip, faArrowUp, faPrescriptionBottle, faPills,
  faListUl,
  faFileUpload,
  faMoneyBillTransfer,
  faSlidersH,
  faChartLine,
  faChartLine,
  faArrowRightArrowLeft
);

// REGULAR ICONS
library.add(
  faCircleCheckReg,
  faCircleXmarkReg,
  faPenToSquareReg,
  faTrashCanReg,
  faUserReg,
  faClockReg,
  faCreditCardReg,
  faEnvelopeReg,
  faBellReg,
  faFolderReg
);

// ============================================================
// INITIALIZE APP - ONLY ONCE
// ============================================================
let appInitialized = false;

async function initializeApp() {
  // ✅ Prevent double initialization
  if (appInitialized) {
    return;
  }
  appInitialized = true;

  try {
    
    // ✅ Step 1: Fetch CSRF token
    try {
      await refreshCsrfToken();
    } catch (csrfError) {
      console.warn('⚠️ CSRF fetch failed:', csrfError);
    }
    
    // ✅ Step 2: Create app
    const app = createApp(App);
    const pinia = createPinia();
    app.use(pinia);
    app.use(router);
    app.component('font-awesome-icon', FontAwesomeIcon);
    
    // ✅ Step 3: Check auth - ONLY ONCE
    try {
      const { useAuthStore } = await import('@/stores/auth');
      const authStore = useAuthStore();
      await authStore.checkAuth();
    } catch (err) {
      console.warn('⚠️ Auth check failed:', err);
    }
    
    app.mount('#app');
    
  } catch (error) {
    console.error('❌ Failed to initialize app:', error);
    
    // ✅ Emergency mount
    console.warn('⚠️ Mounting app in emergency mode...');
    const app = createApp(App);
    const pinia = createPinia();
    app.use(pinia);
    app.use(router);
    app.component('font-awesome-icon', FontAwesomeIcon);
    app.mount('#app');
  }
}

// ✅ Start the app
initializeApp();