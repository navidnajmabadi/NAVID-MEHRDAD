import SwiftUI
import WebKit
import SafariServices

/// A SIPAW web page inside the app, signed in with the same cookies as the native screens.
struct WebScreen: View {
    @EnvironmentObject var api: API
    let path: String
    var title: String? = nil
    @State private var loading = true
    @State private var shownAt = Date()
    @State private var reloadToken = 0

    var body: some View {
        ZStack {
            WebContainer(url: api.url(title == nil ? path : Self.embedded(path)), loading: $loading, reloadToken: reloadToken)
            if loading { PawLoading().transition(.opacity) }
        }
            .animation(.easeOut(duration: 0.2), value: loading)
            .background(Theme.bg.ignoresSafeArea())
            .navigationTitle("")   // the page shows its own big title
            .navigationBarTitleDisplayMode(.inline)
            // Coming back to a tab after a while shows fresh numbers, not the page from before.
            .onAppear { if Date().timeIntervalSince(shownAt) > 20 { reloadToken += 1 }; shownAt = Date() }
            .onReceive(NotificationCenter.default.publisher(for: UIApplication.willEnterForegroundNotification)) { _ in reloadToken += 1 }
    }
}

extension WebScreen {
    /// Pages opened from More get ?embed=1: the page hides its own menu button (the app's back arrow is there instead).
    static func embedded(_ path: String) -> String {
        guard let hash = path.firstIndex(of: "#") else { return path + (path.contains("?") ? "&" : "?") + "embed=1" }
        let base = String(path[..<hash]), frag = String(path[hash...])
        return base + (base.contains("?") ? "&" : "?") + "embed=1" + frag
    }
}

struct WebContainer: UIViewRepresentable {
    let url: URL
    @Binding var loading: Bool
    var onPath: ((String) -> Void)? = nil
    var reloadToken: Int = 0

    func makeUIView(context: Context) -> WKWebView {
        let cfg = WKWebViewConfiguration()
        cfg.websiteDataStore = .default()
        let web = WKWebView(frame: .zero, configuration: cfg)
        web.customUserAgent = Config.userAgent + " Mobile Safari"
        web.allowsBackForwardNavigationGestures = true
        web.isOpaque = false
        web.navigationDelegate = context.coordinator
        web.uiDelegate = context.coordinator
        // Hand the native session over to the web view, then load the page.
        let store = cfg.websiteDataStore.httpCookieStore
        let cookies = (HTTPCookieStorage.shared.cookies ?? []).filter { $0.domain.contains(url.host ?? "") || (url.host ?? "").hasSuffix($0.domain) }
        let group = DispatchGroup()
        cookies.forEach { group.enter(); store.setCookie($0) { group.leave() } }
        group.notify(queue: .main) { web.load(URLRequest(url: url)) }
        return web
    }

    func updateUIView(_ uiView: WKWebView, context: Context) {
        context.coordinator.onPath = onPath
        if reloadToken != context.coordinator.reloadToken {
            context.coordinator.reloadToken = reloadToken
            if uiView.url != nil { uiView.reload() }
        }
    }
    func makeCoordinator() -> Coordinator { let c = Coordinator(loading: $loading); c.onPath = onPath; return c }

    final class Coordinator: NSObject, WKNavigationDelegate, WKUIDelegate {
        var loading: Binding<Bool>
        var onPath: ((String) -> Void)?
        var reloadToken = 0
        init(loading: Binding<Bool>) { self.loading = loading }

        func webView(_ webView: WKWebView, didStartProvisionalNavigation navigation: WKNavigation!) { loading.wrappedValue = true }
        func webView(_ webView: WKWebView, didFinish navigation: WKNavigation!) {
            loading.wrappedValue = false
            if let u = webView.url { onPath?((u.lastPathComponent) + (u.query.map { "?" + $0 } ?? "")) }
        }
        func webView(_ webView: WKWebView, didFail navigation: WKNavigation!, withError error: Error) { loading.wrappedValue = false }
        func webView(_ webView: WKWebView, didFailProvisionalNavigation navigation: WKNavigation!, withError error: Error) { loading.wrappedValue = false }

        /// The web pages ask "Are you sure?" with confirm(); without this the question never shows and nothing happens.
        func webView(_ webView: WKWebView, runJavaScriptConfirmPanelWithMessage message: String, initiatedByFrame frame: WKFrameInfo, completionHandler: @escaping (Bool) -> Void) {
            let alert = UIAlertController(title: nil, message: message, preferredStyle: .alert)
            alert.addAction(UIAlertAction(title: "Cancel", style: .cancel) { _ in completionHandler(false) })
            alert.addAction(UIAlertAction(title: "OK", style: .default) { _ in completionHandler(true) })
            Self.top()?.present(alert, animated: true) ?? completionHandler(false)
        }
        func webView(_ webView: WKWebView, runJavaScriptAlertPanelWithMessage message: String, initiatedByFrame frame: WKFrameInfo, completionHandler: @escaping () -> Void) {
            let alert = UIAlertController(title: nil, message: message, preferredStyle: .alert)
            alert.addAction(UIAlertAction(title: "OK", style: .default) { _ in completionHandler() })
            Self.top()?.present(alert, animated: true) ?? completionHandler()
        }
        /// Camera and microphone questions from pages of our own site are answered by the system prompt.
        func webView(_ webView: WKWebView, requestMediaCapturePermissionFor origin: WKSecurityOrigin, initiatedByFrame frame: WKFrameInfo, type: WKMediaCaptureType, decisionHandler: @escaping (WKPermissionDecision) -> Void) {
            decisionHandler(origin.host == Config.baseURL.host ? .prompt : .deny)
        }
        private static func top() -> UIViewController? {
            var vc = UIApplication.shared.connectedScenes.compactMap { ($0 as? UIWindowScene)?.keyWindow }.first?.rootViewController
            while let p = vc?.presentedViewController { vc = p }
            return vc
        }

        /// Pages of our own site stay in the app; other sites (vet links to maps, legal text) open in Safari.
        func webView(_ webView: WKWebView, decidePolicyFor action: WKNavigationAction, decisionHandler: @escaping (WKNavigationActionPolicy) -> Void) {
            if let url = action.request.url, url.scheme == "sipaw", url.host == "plus" {   // "Open Plus" button on the Billing page
                NotificationCenter.default.post(name: .sipawOpenPlus, object: nil)
                decisionHandler(.cancel); return
            }
            // Signed out on a web page (Settings → Log out, or an expired session sent to the login page):
            // go back to the app's own login screen (Apple, Google, email), never the website's login inside the app.
            if let url = action.request.url, url.host == Config.baseURL.host, action.targetFrame?.isMainFrame ?? true {
                let page = url.pageName
                let landing = url.path.isEmpty || url.path == "/" || page == "index"
                if ["logout", "login", "signup", "forgot-password"].contains(page) || (landing && action.navigationType != .linkActivated) {
                    NotificationCenter.default.post(name: .sipawSignedOut, object: nil)
                    decisionHandler(.cancel); return
                }
            }
            guard let url = action.request.url, action.navigationType == .linkActivated, let host = url.host else { decisionHandler(.allow); return }
            if host == Config.baseURL.host { decisionHandler(.allow) } else { UIApplication.shared.open(url); decisionHandler(.cancel) }
        }
    }
}

struct SafariSheet: UIViewControllerRepresentable {
    let url: URL
    func makeUIViewController(context: Context) -> SFSafariViewController { SFSafariViewController(url: url) }
    func updateUIViewController(_ vc: SFSafariViewController, context: Context) {}
}

extension URL {
    /// "welcome" for both /welcome.php and /welcome: the website may drop the .php from its addresses.
    var pageName: String { lastPathComponent.hasSuffix(".php") ? String(lastPathComponent.dropLast(4)) : lastPathComponent }
}

extension Notification.Name {
    static let sipawOpenPlus = Notification.Name("sipawOpenPlus")
    static let sipawSignedOut = Notification.Name("sipawSignedOut")
}
