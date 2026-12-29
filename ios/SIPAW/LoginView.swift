import SwiftUI
import AuthenticationServices

/// Option B login: SIPO waves; Apple, Google, or email (Apple requires its button whenever Google is offered).
struct LoginView: View {
    @EnvironmentObject var api: API
    @State private var email = ""
    @State private var password = ""
    @State private var busy = false
    @State private var error = ""
    @State private var showEmail = false
    @State private var showSignup = false
    @State private var showForgot = false
    @State private var accept = false
    @State private var legal: URL?
    @FocusState private var typing: Bool

    var body: some View {
        ScrollView {
            VStack(spacing: 14) {
                if !typing {   // make room for the keyboard
                    ZStack(alignment: .bottom) {
                        Circle().fill(Color(hex: 0xFFE2C2)).frame(width: 230, height: 230)
                        Image("SipoWave").resizable().scaledToFit().frame(height: 220).accessibilityLabel("SIPO waving")
                    }
                    .frame(height: 236).clipShape(Rectangle()).padding(.top, 24)
                }
                Wordmark(width: 100)
                Text("Woof! I’m SIPO").font(.title.weight(.black))
                Text("Your pet’s new best friend.").foregroundStyle(Theme.sub)

                VStack(alignment: .leading, spacing: 6) {
                    Toggle(isOn: $accept) {
                        (Text("I accept the ") + Text("Terms").underline() + Text(" and ") + Text("Privacy Policy").underline() + Text("."))
                            .font(.footnote).foregroundStyle(Theme.text)
                    }
                    .toggleStyle(.switch)
                    TermsDropDown { legal = api.url("legal.php?doc=\($0)") }
                    if !accept { Text("Accept to continue.").font(.caption).foregroundStyle(Theme.sub) }
                }
                .padding(.top, 8)

                SocialSignIn(accept: accept, busy: $busy, error: $error)

                if showEmail {
                    VStack(alignment: .leading, spacing: 6) {
                        Text("Email").font(.footnote.weight(.semibold))
                        TextField("you@example.com", text: $email)
                            .textContentType(.emailAddress).keyboardType(.emailAddress).textInputAutocapitalization(.never).autocorrectionDisabled()
                            .focused($typing).fieldBox()
                        Text("Password").font(.footnote.weight(.semibold)).padding(.top, 6)
                        SecureField("Password", text: $password).textContentType(.password).focused($typing).fieldBox()
                    }
                    Button { Task { await signIn() } } label: {
                        HStack { if busy { ProgressView().tint(.white) }; Text("Log in").font(.body.weight(.heavy)) }
                            .frame(maxWidth: .infinity, minHeight: 52)
                            .background(Theme.blue, in: RoundedRectangle(cornerRadius: 18)).foregroundStyle(.white)
                    }
                    .disabled(busy || email.isEmpty || password.isEmpty || !accept).opacity(accept ? 1 : 0.45)
                    HStack {
                        Button("Forgot password?") { showForgot = true }
                        Spacer()
                        Button("Create an account") { showSignup = true }
                    }.font(.footnote.weight(.semibold))
                } else {
                    Button { withAnimation { showEmail = true } } label: {
                        Text("Log in with email").font(.body.weight(.heavy))
                            .frame(maxWidth: .infinity, minHeight: 52)
                            .background(Theme.blue, in: RoundedRectangle(cornerRadius: 18)).foregroundStyle(.white)
                    }
                    .disabled(!accept).opacity(accept ? 1 : 0.45)
                    Button("New here? Create an account") { showSignup = true }.font(.footnote.weight(.semibold))
                }
                if !error.isEmpty { Text(error).foregroundStyle(.red).font(.footnote).multilineTextAlignment(.center) }
            }
            .padding(.horizontal, 24)
            .padding(.bottom, 24)
        }
        .scrollDismissesKeyboard(.interactively)
        .animation(.easeOut(duration: 0.2), value: typing)
        .background(Color(hex: 0xFFF3E3).ignoresSafeArea())
        .overlay { if busy { PawLoading(text: "Signing you in…") } }
        .sheet(isPresented: $showSignup) { SignupView() }
        .sheet(isPresented: $showForgot) { SafariSheet(url: api.url("forgot-password.php")) }
        .sheet(item: $legal) { SafariSheet(url: $0) }
    }

    private func signIn() async {
        busy = true; error = ""
        defer { busy = false }
        do { try await api.login(email: email.trimmingCharacters(in: .whitespaces), password: password) }
        catch { self.error = error.localizedDescription }
    }
}

/// Continue with Apple and Google, on log in and on sign up. Both also create the account the first time.
/// Locked until the Terms are accepted.
struct SocialSignIn: View {
    @EnvironmentObject var api: API
    @Environment(\.webAuthenticationSession) private var webAuth
    let accept: Bool
    @Binding var busy: Bool
    @Binding var error: String

    var body: some View {
        VStack(spacing: 14) {
            SignInWithAppleButton(.continue) { req in
                req.requestedScopes = [.fullName, .email]
            } onCompletion: { result in
                Task { await apple(result) }
            }
            .signInWithAppleButtonStyle(.black)
            .frame(height: 52)
            .clipShape(RoundedRectangle(cornerRadius: 18))

            Button { Task { await google() } } label: {
                Text("Continue with Google").font(.body.weight(.heavy))
                    .frame(maxWidth: .infinity, minHeight: 52)
                    .background(Theme.panel, in: RoundedRectangle(cornerRadius: 18))
                    .overlay(RoundedRectangle(cornerRadius: 18).stroke(Theme.text, lineWidth: 2))
                    .foregroundStyle(Theme.text)
            }
        }
        .disabled(!accept || busy).opacity(accept ? 1 : 0.45)
    }

    private func google() async {
        error = ""
        do {
            let callback = try await webAuth.authenticate(using: api.url("oauth/google-start.php?app=1&terms=1"), callbackURLScheme: "sipaw", preferredBrowserSession: .ephemeral)
            busy = true
            defer { busy = false }
            try await api.finishWebSignIn(callback: callback)
        } catch let e as ASWebAuthenticationSessionError where e.code == .canceledLogin {
            // closed the sheet: nothing to say
        } catch {
            self.error = error.localizedDescription
        }
    }

    private func apple(_ result: Result<ASAuthorization, Error>) async {
        error = ""
        switch result {
        case .success(let auth):
            guard let cred = auth.credential as? ASAuthorizationAppleIDCredential, let data = cred.identityToken, let token = String(data: data, encoding: .utf8) else {
                error = "Apple sign-in did not finish. Please try again."
                return
            }
            let name = [cred.fullName?.givenName, cred.fullName?.familyName].compactMap { $0 }.joined(separator: " ")
            busy = true
            defer { busy = false }
            do { try await api.appleSignIn(identityToken: token, name: name) } catch { self.error = error.localizedDescription }
        case .failure(let e):
            // The number says why (1000: the build has no Sign in with Apple permission, or the device has no Apple Account).
            if (e as? ASAuthorizationError)?.code != .canceled { error = "Apple sign-in did not finish (code \((e as NSError).code)). Please try again, or use Google or email." }
        }
    }
}

/// The points of the Terms that matter most, one tap away on log in and sign up; `open` shows the full text ("terms" or "privacy").
/// Keep the points the same as "In short" in lib/legal_text.php.
struct TermsDropDown: View {
    let open: (String) -> Void
    @State private var expanded = false
    private let points = [
        "SIPO and SIPAW are AI and can make mistakes. Answers can be wrong or incomplete.",
        "SIPAW is not a veterinarian. SIPO can only say what may be behind a problem. It does not give cures, treatments or medicine. For any health problem, go to your vet. In an emergency, call your vet or an emergency clinic now.",
        "You are responsible for your pet’s care and for the decisions you make. We are not responsible for what happens because of something SIPO or SIPAW said, as far as the law allows.",
    ]

    var body: some View {
        DisclosureGroup(isExpanded: $expanded) {
            VStack(alignment: .leading, spacing: 10) {
                ForEach(points, id: \.self) { p in
                    HStack(alignment: .firstTextBaseline, spacing: 8) { Text("•"); Text(p).fixedSize(horizontal: false, vertical: true) }
                }
                Button("Read the full Terms") { open("terms") }.fontWeight(.semibold).frame(minHeight: 44)
                Button("Read the Privacy Policy") { open("privacy") }.fontWeight(.semibold).frame(minHeight: 44)
            }
            .font(.footnote).foregroundStyle(Theme.text)
            .frame(maxWidth: .infinity, alignment: .leading).padding(.top, 8)
        } label: {
            Text("Read the Terms").font(.footnote.weight(.semibold)).foregroundStyle(Theme.text).frame(minHeight: 32)
        }
        .tint(Theme.blue)
        .padding(.horizontal, 14).padding(.vertical, 6)
        .background(Theme.panel, in: RoundedRectangle(cornerRadius: 14))
    }
}
