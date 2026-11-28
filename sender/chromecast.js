// Chromecast sender API wrapper

const SECURE_CONTEXT_REQUIRED = 'Casting requires HTTPS - open the sender via https://' + location.host + location.pathname

// chrome.cast reports errors as objects, while missing API is reported as a plain string
function describeError(error) {
  if (typeof error == 'string') return error
  return error && (error.description || 'Cast error ' + error.code) || 'Cast is not available'
}

export class Chromecast {
  namespace = 'urn:x-cast:message'
  onMessage = () => {}
  onError = e => console.error(e)

  constructor(appId) {
    window['__onGCastApiAvailable'] = (loaded, error) => {
      if (loaded) {
        const sessionRequest = new chrome.cast.SessionRequest(appId)
        const apiConfig = new chrome.cast.ApiConfig(sessionRequest, this.sessionListener.bind(this), this.receiverListener.bind(this))
        chrome.cast.initialize(apiConfig, () => {}, e => this.onError(describeError(e)))
      }
      else this.onError(window.isSecureContext ? describeError(error) : SECURE_CONTEXT_REQUIRED)
    }
  }

  sessionListener(session, callback) {
    this.session = session
    this.message('url:' + location.href.replace('/sender/', '/receiver/'), callback)
    session.addMessageListener(this.namespace, this.onMessage)
    session.addUpdateListener(() => {
      if (session.status != chrome.cast.SessionStatus.CONNECTED) this.session = null
    })
  }

  receiverListener(status) {
    if (!this.session) console.log('receiver: ' + status)
  }

  start(callback) {
    if (window.chrome && chrome.cast)
      chrome.cast.requestSession(session => this.sessionListener(session, callback), e => this.onError(describeError(e)))
    else
      this.onError(window.isSecureContext ? 'Cast is not available in this browser' : SECURE_CONTEXT_REQUIRED)
  }

  message(message, callback) {
    if (this.session) this.session.sendMessage(this.namespace, message, callback || (() => {}), e => this.onError(describeError(e)))
    else this.start(() => setTimeout(() => this.message(message, callback), 1000))
  }
}
