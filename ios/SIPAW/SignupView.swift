import SwiftUI

/// Create an account inside the app. On success the person is signed in and RootView shows the welcome steps.
struct SignupView: View {
    @EnvironmentObject var api: API
    @Environment(\.dismiss) private var dismiss
    @State private var nickname = ""
    @State private var email = ""
    @State private var password = ""
    @State private var accept = false
    @State private var busy = false
    @State private var error = ""
    @State private var legal: URL?

    private var ready: Bool { !nickname.trimmingCharacters(in: .whitespaces).isEmpty && email.contains("@") && password.count >= 8 && accept }

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 14) {
                    Image("SipoWave").resizable().scaledToFit().frame(height: 130).frame(maxWidth: .infinity)
                    Text("Join SIPAW").font(.title.weight(.black))
                    Text("SIPO keeps track of your pet’s care so you don’t have to. No real name needed.").foregroundStyle(Theme.sub)

                    Toggle(isOn: $accept) {
                        (Text("I accept the ") + Text("Terms").underline() + Text(" and ") + Text("Privacy Policy").underline() + Text("."))
                            .font(.footnote).foregroundStyle(Theme.sub)
                    }
                    .toggleStyle(.switch)
                    TermsDropDown { legal = api.url("legal.php?doc=\($0)") }
                    if !accept { Text("Accept to continue.").font(.caption).foregroundStyle(Theme.sub) }

                    SocialSignIn(accept: accept, busy: $busy, error: $error)
                    Text("or sign up with email").font(.footnote.weight(.semibold)).foregroundStyle(Theme.sub).frame(maxWidth: .infinity)

                    label("What should SIPO call you?")
                    TextField("A nickname is perfect", text: $nickname).textContentType(.nickname).fieldBox()
                    label("Email")
                    TextField("you@example.com", text: $email)
                        .textContentType(.emailAddress).keyboardType(.emailAddress).textInputAutocapitalization(.never).autocorrectionDisabled().fieldBox()
                    label("Password")
                    SecureField("At least 8 characters", text: $password).textContentType(.newPassword).fieldBox()

                    Button { Task { await create() } } label: {
                        HStack { if busy { ProgressView().tint(.white) }; Text("Create account").font(.body.weight(.heavy)) }
                            .frame(maxWidth: .infinity, minHeight: 52)
                            .background(ready ? Theme.blue : Theme.blue.opacity(0.4), in: RoundedRectangle(cornerRadius: 18))
                            .foregroundStyle(.white)
                    }
                    .disabled(!ready || busy)
                }
                .padding(24)
            }
            .scrollDismissesKeyboard(.interactively)
            .background(Color(hex: 0xFFF3E3).ignoresSafeArea())
            .toolbar { ToolbarItem(placement: .cancellationAction) { Button("Cancel") { dismiss() } } }
            .navigationBarTitleDisplayMode(.inline)
            .alert("Sign up did not finish", isPresented: Binding(get: { !error.isEmpty }, set: { if !$0 { error = "" } })) { Button("OK") {} } message: { Text(error) }
            .sheet(item: $legal) { SafariSheet(url: $0) }
        }
    }

    private func label(_ t: String) -> some View { Text(t).font(.footnote.weight(.semibold)).padding(.top, 4) }

    private func create() async {
        busy = true; error = ""
        defer { busy = false }
        do { try await api.signUp(nickname: nickname.trimmingCharacters(in: .whitespaces), email: email.trimmingCharacters(in: .whitespaces), password: password) }
        catch { self.error = error.localizedDescription }
    }
}

extension URL: @retroactive Identifiable { public var id: String { absoluteString } }
