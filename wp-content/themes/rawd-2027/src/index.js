// Fonts (self-hosted, no Google Fonts request)
import '@fontsource-variable/fraunces/opsz.css'
import '@fontsource-variable/fraunces/opsz-italic.css'
import '@fontsource-variable/inter'

import './css/app.scss'

/* -----------------------------------------
  IMPORT JS
----------------------------------------- */

// Utility
import browserClasses from './js/utils/bowser'
import lazyLoad from './js/utils/lazy'
import { isInView, isInViewVideo } from './js/utils/inview'
import windowHeightInit from './js/utils/window-height'

// Components
import cHeaderInit from './js/components/c-header'
import cMenuInit from './js/components/c-menu'
import cSwipeInit from './js/components/c-swipe'
import cPopup from './js/components/c-popup'
import cTabs from './js/components/c-tabs'
import cToggleBlock from './js/components/c-toggle-block'

/* -----------------------------------------
  INIT
----------------------------------------- */

const initScripts = {
	init: function () {
		// Utility
		browserClasses()
		lazyLoad()
		isInView()
		isInViewVideo()
		windowHeightInit()

		// Components
		cHeaderInit()
		cMenuInit()
		cSwipeInit()
		cPopup()
		cTabs()
		cToggleBlock()
	}
}
initScripts.init()
