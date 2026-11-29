import SwiftUI

struct LoginView: View {
    @EnvironmentObject var api: API
    @State private var email = ""
    @State private var password = ""
    @State private var busy = false
    @State private var error = ""
    @State private var showSignup = false
    @State private var showForgot = false
    @FocusState private var typing: Bool

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 18) {
                Wordmark(width: 120).padding(.top, 12)
                if !typing {   // make room for the keyboard
                    Image("SipoWave").resizable().scaledToFit().frame(height: 190).frame(maxWidth: .infinity).accessibilityLabel("SIPO waving")
                }
                Text("Welcome back").font(.title.bold())
                Text("SIPO has been keeping an eye on things. Log in to catch up.").foregroundStyle(Theme.sub)

                VStack(alignment: .leading, spacing: 6) {
                    Text("Email").font(.footnote.weight(.semibold))
                    TextField("you@example.com", text: $email)
                        .textContentType(.emailAddress).keyboardType(.emailAddress).textInputAutocapitalization(.never).autocorrectionDisabled()
                        .focused($typing)
                        .fieldBox()
                }
                VStack(alignment: .leading, spacing: 6) {
                    Text("Password").font(.footnote.weight(.semibold))
                    SecureField("Password", text: $password)
                        .textContentType(.password)
                        .focused($typing)
                        .fieldBox()
                }
                if !error.isEmpty { Text(error).foregroundStyle(.red).font(.footnote) }

                Button {
                    Task { await signIn() }
                } label: {
                    HStack { if busy { ProgressView().tint(.white) }; Text("Log in").bold() }
                        .frame(maxWidth: .infinity, minHeight: 50)
                        .background(Theme.blue, in: Capsule()).foregroundStyle(.white)
                }
                .disabled(busy || email.isEmpty || password.isEmpty)

                HStack {
                    Button("Forgot password?") { showForgot = true }
                    Spacer()
                    Button("Create an account") { showSignup = true }
                }.font(.footnote)
            }
            .padding(.horizontal, 24)
            .padding(.bottom, 24)
        }
        .scrollDismissesKeyboard(.interactively)
        .animation(.easeOut(duration: 0.2), value: typing)
        .background(Theme.bg.ignoresSafeArea())
        .sheet(isPresented: $showSignup) { SafariSheet(url: api.url("signup.php")) }
        .sheet(isPresented: $showForgot) { SafariSheet(url: api.url("forgot-password.php")) }
    }

    private func signIn() async {
        busy = true; error = ""
        defer { busy = false }
        do { try await api.login(email: email.trimmingCharacters(in: .whitespaces), password: password) }
        catch { self.error = error.localizedDescription }
    }
}
